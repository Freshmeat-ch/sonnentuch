// Imported here so Vite bundles it as dist/assets/main.css.
import '../css/main.css';
import { initAccordions } from './accordion.js';
import { initBreadcrumb } from './breadcrumb.js';
import { initDealerSearch } from './dealer-search.js';
import { initDownloadFilters } from './download-filter.js';
import { initFabricGenerator } from './fabric-generator.js';
import { initFormValidation } from './form-validation.js';
import { initGalleries } from './gallery.js';
import { initInternMap } from './intern-map.js';
import { initJumpNav } from './jump-nav.js';
import { initLightbox } from './lightbox.js';
import { initMegamenu } from './megamenu.js';
import { initMobileNav } from './mobile-nav.js';
import { initSearch } from './search.js';
import { initSliders } from './slider.js';
import { initSlideshows } from './slideshow.js';

initAccordions();
initBreadcrumb();
initDealerSearch();
initDownloadFilters();
initFabricGenerator();
initFormValidation();
initGalleries();
initInternMap();
initJumpNav();
initLightbox();
initMegamenu();
initMobileNav();
initSearch();
initSliders();
initSlideshows();

// Design test: ?megamenu=zeile shows the former light yellow row hover in the megamenu.
const megamenuVariant = new URLSearchParams(location.search).get('megamenu');
if (megamenuVariant) document.documentElement.dataset.megamenu = megamenuVariant;
