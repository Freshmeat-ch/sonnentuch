// Links to #stoffgenerator or with data-fabric-generator open the fabric generator overlay (Figma «Notiz Stoffgenerator»).
// TYPO3 sets data-fabric-generator on links to the Stoffgenerator page, whose URL remains the fallback without JS.
// Below lg the hint «Am besten am Computer» comes first; «Trotzdem öffnen» then opens the overlay full screen.

const smallScreen = window.matchMedia('(max-width: 63.99rem)');

export function initFabricGenerator() {
  const generator = document.getElementById('stoffgenerator');
  const hint = document.getElementById('stoffgenerator-hinweis');
  if (!generator || !hint) return;

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href="#stoffgenerator"], a[data-fabric-generator]');
    if (!link) return;
    event.preventDefault();
    // The trigger may sit in the mobile navigation, which is not a dialog and stays open underneath.
    (smallScreen.matches ? hint : generator).showModal();
  });

  hint.querySelector('[data-fabric-generator-open]').addEventListener('click', () => {
    hint.close();
    generator.showModal();
  });

  // A click on the darkened area outside the box closes it, like Esc.
  for (const dialog of [generator, hint]) {
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) dialog.close();
    });
  }
}
