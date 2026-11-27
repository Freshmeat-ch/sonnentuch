<?php

namespace Deployer;

require 'vendor/autoload.php';

import('recipe/common.php');
require 'contrib/rsync.php';   // provides the `rsync` task (local build → remote release)

// ─── Per-server settings (hostname, deploy_path, http_user, binaries, …) ──────
// Defined in hosts.yml — add a block there for each deployment target.
import('hosts.yml');

// ─── Project settings ─────────────────────────────────────────────────────────
// Artifact model: the app is built entirely in CI (composer --no-dev + Vite),
// then the finished tree is rsync'd to the server. The server never runs git or
// composer — so no `repository` and no `deploy:update_code`/`deploy:vendors`.
set('application', 'sonnentuch');
set('allow_anonymous_stats', false);
set('keep_releases', 5);
set('default_timeout', 300);

// TYPO3_CONTEXT used by CLI tasks (schema update, cache flush).
// Overridden per host in hosts.yml (e.g. 'Production/Staging' for staging).
set('typo3_context', 'Production');

// ─── Shared dirs (persisted in shared/, symlinked into each release) ──────────
set('shared_dirs', [
    'var',
    'public/fileadmin',
    'public/typo3temp',
    'public/uploads',
]);

// ─── Shared files (must be created in {{deploy_path}}/shared/ before first deploy) ─
set('shared_files', [
    'config/system/settings.php',
    'config/additionalConfiguration/ProductionContext.php',
    'config/additionalConfiguration/Production/StagingContext.php',
]);

// ─── Writable dirs ────────────────────────────────────────────────────────────
set('writable_dirs', [
    'var',
    'var/cache',
    'var/log',
    'var/lock',
    'var/session',
    'public/typo3temp',
    'public/fileadmin',
    'public/uploads',
]);
set('writable_mode', 'chmod');
set('writable_chmod_mode', '0775');
set('writable_chmod_recursive', true);

// ─── rsync: push the CI-built workspace into the release directory ────────────
// rsync_src is the CI workspace root (deploy.php's dir); rsync_dest defaults to
// {{release_path}}. Everything under exclude is either build-only, a shared dir,
// or a shared_file symlink that --delete must never remove.
set('rsync_src', __DIR__);
set('rsync', [
    // These keys are all read by contrib/rsync.php's closures — a partial array
    // (missing include/filter/*-file) triggers "Undefined array key" at runtime.
    'exclude-file' => false,
    'include' => [],
    'include-file' => false,
    'filter' => [],
    'filter-file' => false,
    'filter-perdir' => false,
    'exclude' => [
        // VCS / CI / IDE / local tooling
        '.git',
        '.github',
        '.ddev',
        '.idea',
        '.claude',
        '.DS_Store',
        '.gitignore',
        '.gitattributes',
        '/.env',
        '/.env.default',
        // Deployer + build-only sources (already consumed in CI)
        '/deploy.php',
        '/hosts.yml',
        '/rector.php',
        '/node_modules',
        '/patches',
        // Docs / DB dumps that must never reach the server
        '/README.md',
        '/CLAUDE.md',
        '/DOWNLOADCENTER-PLAN.md',
        '/Build',
        '/.vite',
        '/.php-cs-fixer.dist.php',
        '/.php-cs-fixer.cache',
        '/phpstan.neon',
        '/.editorconfig',
        '/*.sql',
        '/*.sql.gz',
        '/db.sql*',
        '/backup*.gz',
        // Shared dirs (managed via deploy:shared symlinks — never sync/delete)
        '/var',
        '/public/fileadmin',
        '/public/typo3temp',
        '/public/uploads',
        // Shared files (symlinked in by deploy:shared — --delete must not touch)
        '/config/system/settings.php',
        '/config/additionalConfiguration/ProductionContext.php',
        '/config/additionalConfiguration/Production/StagingContext.php',
        // Example templates + dev/DDEV-only contexts
        '*.example',
        '/config/additionalConfiguration/Development',
        '/config/additionalConfiguration/DevelopmentContext.php',
        '/config/additionalConfiguration/Production/DDEVContext.php',
    ],
    // a: archive; v: verbose; z: compress. no-owner/group for shared hosting
    // (can't chown). links preserves composer's public/typo3 symlinks; delete
    // keeps the release identical to the built artifact.
    // chmod=D755,F644 FORCES web-readable perms on every transferred file/dir —
    // without this, a restrictive server umask can produce an unreadable
    // .htaccess and Apache 403s the whole release ("unable to read htaccess
    // file, denying access to be safe"). All PHP is invoked as `php <script>`,
    // so nothing on the server needs the executable bit.
    'flags' => 'avz',
    'options' => [
        'no-owner',
        'no-group',
        'chmod=D755,F644',
        'links',
        'delete',
    ],
    'timeout' => 600,
]);

// Seed vendor + public/typo3 from the previous release before rsync, so rsync
// only transfers deltas instead of re-uploading the full tree each deploy.
set('copy_dirs', [
    'vendor',
    'public/typo3',
]);

// ─── Task: DB backup before schema changes ───────────────────────────────────
// Dumps the live DB into the PREVIOUS release so a bad database:updateschema can
// be rolled back. Credentials are read at runtime from the server-side shared
// config/system/settings.php (symlinked in by deploy:shared) — never hardcoded
// here or in CI. MYSQL_PWD keeps the password out of the process list / logs.
desc('Backup DB into the previous release before schema changes');
task('typo3:database_backup', function () {
    if (!has('previous_release')) {
        writeln('<comment>No previous release — skipping DB backup (first deploy).</comment>');
        return;
    }
    within('{{release_path}}', function () {
        $extract = "\$s=require 'config/system/settings.php';"
            . "\$d=\$s['DB']['Connections']['Default'];"
            . "echo \$d['host'].' '.\$d['user'].' '.\$d['password'].' '.\$d['dbname'];";
        $creds = run('{{bin/php}} -r ' . escapeshellarg($extract));
        [$dbHost, $dbUser, $dbPass, $dbName] = explode(' ', trim($creds));
        run(sprintf(
            'MYSQL_PWD=%s mysqldump -h%s -u%s %s | gzip -c > {{previous_release}}/db-backup.sql.gz',
            escapeshellarg($dbPass),
            escapeshellarg($dbHost),
            escapeshellarg($dbUser),
            escapeshellarg($dbName)
        ));
        writeln('<info>DB backup written to {{previous_release}}/db-backup.sql.gz</info>');
    });
});

// ─── Task: clear stale cache before the schema build ─────────────────────────
// var/ and public/typo3temp/ are SHARED across releases. Booting TYPO3 for
// database:updateschema would otherwise deserialize the PREVIOUS release's
// cached class definitions (e.g. content-blocks TcaFieldDefinition objects from
// an older version) and crash on shape mismatches. Wipe the file caches so the
// new release rebuilds them from its own code. (Runs on the shared dirs via the
// release symlinks, so the live site simply regenerates caches on next request.)
desc('Clear TYPO3 file caches before schema build (avoid stale serialized definitions)');
task('typo3:cache_clear', function () {
    within('{{release_path}}', function () {
        run('rm -rf var/cache/* || true');
        run('rm -rf public/typo3temp/var/cache/* || true');
    });
});

// ─── Task: preflight — validate shared config files before booting TYPO3 ─────
// The shared config/system/settings.php is read by TYPO3's
// ConfigurationManager::getLocalConfiguration(): array via `require`, so a file
// with no `return [...]` yields int 1 and crashes deep in bootstrap with an
// opaque "must be of type array, int returned" TypeError. Fail fast here with a
// clear message pointing at the offending shared file (a common first-deploy
// mistake: pasting the $GLOBALS-style context overlay into settings.php).
desc('Validate shared config files (settings.php must return an array) before schema build');
task('typo3:config_check', function () {
    within('{{release_path}}', function () {
        $php = "\$f='config/system/settings.php';"
            . "if(!is_file(\$f)){fwrite(STDERR,\$f.' missing (shared_file not created on server?)'.PHP_EOL);exit(1);}"
            . "if(!is_array(require \$f)){fwrite(STDERR,\$f.' does not return an array — copy it from settings.php.example, not from a Context.php overlay.'.PHP_EOL);exit(1);}";
        run('{{bin/php}} -r ' . escapeshellarg($php));
        writeln('<info>Shared settings.php returns a valid array.</info>');
    });
});

// ─── Task: TYPO3 database schema update ──────────────────────────────────────
desc('Run TYPO3 database:updateschema');
task('typo3:database_schema', function () {
    within('{{release_path}}', function () {
        run('TYPO3_CONTEXT={{typo3_context}} {{bin/php}} vendor/bin/typo3 database:updateschema --raw "*"');
    });
});

// ─── Task: TYPO3 extension setup ──────────────────────────────────────────────
// The standard post-`composer install` step: additive schema update, static SQL
// data (ext_tables_static+adt.sql) and Initialisation/ imports of all active
// extensions. Imports are tracked in sys_registry, so it is idempotent. Missing
// extension configuration defaults are NOT written here — TYPO3 fills them into
// the shared settings.php lazily on first access (ExtensionConfiguration::get()).
desc('Set up all extensions (static data, initialisation imports)');
task('typo3:extension_setup', function () {
    within('{{release_path}}', function () {
        run('TYPO3_CONTEXT={{typo3_context}} {{bin/php}} vendor/bin/typo3 extension:setup --no-interaction');
    });
});

// ─── Task: TYPO3 upgrade wizards ──────────────────────────────────────────────
// Runs every pending upgrade wizard, so the server DB reaches the state that was
// tested locally after a TYPO3 update. Runs after the schema update (wizards rely
// on the new columns) and before the symlink swap: a failing wizard aborts the
// deploy while the previous release stays live (DB dump in previous_release).
// Wizards already done are recorded in sys_registry → a no-op on regular deploys.
// --no-interaction: confirmable wizards take their default answer.
desc('Run all pending TYPO3 upgrade wizards');
task('typo3:upgrade_wizards', function () {
    within('{{release_path}}', function () {
        run('TYPO3_CONTEXT={{typo3_context}} {{bin/php}} vendor/bin/typo3 upgrade:run --no-interaction');
    });
});

// ─── Task: TYPO3 cache flush ──────────────────────────────────────────────────
desc('Flush TYPO3 caches');
task('typo3:cache_flush', function () {
    within('{{release_path}}', function () {
        run('TYPO3_CONTEXT={{typo3_context}} {{bin/php}} vendor/bin/typo3 cache:flush');
    });
});

// ─── Task: TYPO3 cache warmup ─────────────────────────────────────────────────
// Rebuilds the DI container after flush so the first live request isn't slow.
desc('Warm up TYPO3 caches (rebuild DI container)');
task('typo3:cache_warmup', function () {
    within('{{release_path}}', function () {
        run('TYPO3_CONTEXT={{typo3_context}} {{bin/php}} vendor/bin/typo3 cache:warmup');
    });
});

// ─── Task: OPcache reset (best-effort) ────────────────────────────────────────
// After the symlink swap, PHP-FPM/CGI can keep serving stale bytecode from the
// old release path. Portable web-file approach (killall php-cgi is not permitted
// on shared hosting): write a throwaway flush_opcache.php into the live webroot,
// curl it, and trap-clean it up even on error / disconnect.
//   curl -fsS: -f returns non-zero on HTTP 4xx/5xx, -sS hides progress but keeps
//   the error message. This is BEST-EFFORT: some managed hosts (e.g. hostpoint)
//   block executing any PHP entry point but index.php and answer 403. That must
//   NOT fail an otherwise-successful deploy — those hosts run
//   opcache.validate_timestamps=On, so PHP picks up the swapped files by itself.
//   `|| echo <marker>` swallows the non-zero exit so we can warn instead of abort.
desc('Reset PHP OPcache on the live release via a throwaway web file (best-effort)');
task('typo3:opcache_reset', function () {
    within('{{current_path}}', function () {
        $file = 'public/flush_opcache.php';
        $out = run(sprintf(
            'trap "rm -f %1$s" EXIT; echo "<?php opcache_reset(); ?>" > %1$s && '
            . '(curl -fsS {{public_url}}/flush_opcache.php || echo __OPCACHE_RESET_FAILED__)',
            $file
        ));
        if (str_contains($out, '__OPCACHE_RESET_FAILED__')) {
            writeln('<comment>OPcache web-reset could not run (host blocked {{public_url}}/flush_opcache.php). '
                . 'Skipping — PHP will revalidate file timestamps on its own.</comment>');
        }
    });
});

// ─── Main deploy task (artifact / rsync model) ───────────────────────────────
task('deploy', [
    'deploy:info',
    'deploy:setup',
    'deploy:lock',
    'deploy:release',
    'deploy:shared',          // symlink shared dirs + files BEFORE rsync
    'deploy:writable',        // chmod writable dirs
    'deploy:copy_dirs',       // seed vendor + public/typo3 from previous release
    'rsync',                  // push CI-built workspace → release (no git/composer)
    'typo3:config_check',     // fail fast if shared settings.php isn't a valid array
    'typo3:database_backup',  // dump DB into previous_release before schema changes
    'typo3:cache_clear',      // wipe stale shared caches so schema build uses new code
    'typo3:database_schema',  // database:updateschema runs before symlink swap
    'typo3:extension_setup',  // extension:setup — static data / initialisation imports
    'typo3:upgrade_wizards',  // upgrade:run — pending wizards, same state as tested locally
    'deploy:symlink',         // atomic: current → new release (zero downtime)
    'typo3:cache_flush',      // cache:flush after symlink so it targets the live release
    'typo3:cache_warmup',     // rebuild DI container so the first request is fast
    'typo3:opcache_reset',    // clear stale bytecode on the live webroot
    'deploy:unlock',
    'deploy:cleanup',
    'deploy:success',
]);

after('deploy:failed', 'deploy:unlock');
