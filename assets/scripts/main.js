const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// GutSlider has no random-order setting. Shuffle logo slides before it starts Swiper.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.wp-block-gutsliders-logo-carousel').forEach((carousel) => {
    const swiper = carousel.querySelector('.swiper');
    const wrapper = swiper && swiper.querySelector('.swiper-wrapper');

    if (!wrapper || swiper.classList.contains('swiper-initialized')) {
      return;
    }

    const slides = Array.from(wrapper.children).filter((slide) => slide.classList.contains('swiper-slide'));

    for (let index = slides.length - 1; index > 0; index -= 1) {
      const swap = Math.floor(Math.random() * (index + 1));
      const current = slides[index];
      slides[index] = slides[swap];
      slides[swap] = current;
    }

    slides.forEach((slide) => {
      wrapper.appendChild(slide);
    });
  });
}, true);

// Header style on scroll + sticky offset for is-position-sticky blocks
document.addEventListener('DOMContentLoaded', () => {
  const header = document.querySelector('header.wp-block-template-part');
  if (!header) {
    return;
  }

  const setStickyOffset = () => {
    const gap = 45;
    document.documentElement.style.setProperty(
      '--wp--custom--header--sticky-offset',
      `${Math.ceil(header.getBoundingClientRect().height) + gap}px`
    );
  };

  const updateHeader = () => {
    header.classList.toggle('is-scrolled', window.scrollY > 0);
    setStickyOffset();
  };

  setStickyOffset();
  updateHeader();
  window.addEventListener('scroll', updateHeader, { passive: true });
  window.addEventListener('resize', setStickyOffset, { passive: true });

  if (typeof ResizeObserver !== 'undefined') {
    new ResizeObserver(setStickyOffset).observe(header);
  }
});

// FAQ toegankelijkheid
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.rank-math-block .rank-math-list-item').forEach((item, index) => {
    const question = item.querySelector('.rank-math-question');
    const answer = item.querySelector('.rank-math-answer');

    if (!question || !answer) {
      return;
    }

    const answerId = answer.id || `rank-math-answer-${index + 1}`;
    answer.id = answerId;
    answer.hidden = true;

    if (question.tagName !== 'BUTTON') {
      question.setAttribute('role', 'button');
      question.setAttribute('tabindex', '0');
    }

    question.setAttribute('aria-controls', answerId);
    question.setAttribute('aria-expanded', 'false');

    if (!question.id) {
      question.id = `rank-math-question-${index + 1}`;
    }
    answer.setAttribute('aria-labelledby', question.id);

    const closeAllAnswers = () => {
      document.querySelectorAll('.rank-math-block .rank-math-question[aria-expanded="true"]').forEach((openQuestion) => {
        openQuestion.setAttribute('aria-expanded', 'false');
        openQuestion.classList.remove('collapse');
      });

      document.querySelectorAll('.rank-math-block .rank-math-answer').forEach((openAnswer) => {
        openAnswer.hidden = true;
      });
    };

    const toggleAnswer = () => {
      const isExpanded = question.getAttribute('aria-expanded') === 'true';
      closeAllAnswers();

      if (!isExpanded) {
        question.setAttribute('aria-expanded', 'true');
        question.classList.add('collapse');
        answer.hidden = false;
      }
    };

    question.addEventListener('click', toggleAnswer);
    question.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        toggleAnswer();
      }
    });
  });
});

// Keep the mobile nav overlay open while inspecting in DevTools.
document.addEventListener(
  'focusout',
  (event) => {
    if (event.relatedTarget !== null) {
      return;
    }

    const modal = document.querySelector(
      '.wp-block-navigation__responsive-container.is-menu-open'
    );
    if (!modal || !modal.contains(event.target)) {
      return;
    }

    if (!document.hasFocus()) {
      event.stopPropagation();
      return;
    }

    requestAnimationFrame(() => {
      if (document.hasFocus() || modal.classList.contains('is-menu-open')) {
        return;
      }

      const nav = modal.closest('nav');
      if (!nav) {
        return;
      }

      const openBtn = nav.querySelector(
        'button.wp-block-navigation__responsive-container-open'
      );
      if (openBtn) {
        openBtn.click();
      }
    });
  },
  true
);

document.addEventListener('click', (event) => {
  if (event.target.closest('.wp-block-navigation-submenu__toggle')) {
    return;
  }

  const overlayContainer = document.querySelector(
    '.wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__overlay-container'
  );
  if (!overlayContainer || !overlayContainer.contains(event.target)) {
    return;
  }

  const iconTrigger = event.target.closest('.wp-block-navigation__submenu-icon');
  const linkTrigger = event.target.closest('a.wp-block-navigation-item__content');
  const trigger = iconTrigger || linkTrigger;
  if (!trigger) {
    return;
  }

  const parentItem = trigger.closest('li.has-child');
  if (!parentItem || !overlayContainer.contains(parentItem)) {
    return;
  }

  // Only toggle when interacting with the parent item link/icon, not nested links.
  const parentLink = parentItem.querySelector(':scope > a.wp-block-navigation-item__content');
  const parentIcon = parentItem.querySelector(':scope > .wp-block-navigation__submenu-icon');
  if (trigger !== parentLink && trigger !== parentIcon && !parentIcon?.contains(trigger)) {
    return;
  }

  const submenu = parentItem.querySelector(':scope > .wp-block-navigation__submenu-container');
  if (!submenu) {
    return;
  }

  const href = parentLink ? parentLink.getAttribute('href') : null;
  const isPlaceholderLink = !href || href === '#' || href.startsWith('#');
  const isAlreadyOpen = parentItem.classList.contains('open');

  // First click opens submenu; second click on a real URL follows the link.
  if (linkTrigger === parentLink && !isPlaceholderLink && isAlreadyOpen) {
    return;
  }

  event.preventDefault();

  overlayContainer.querySelectorAll('li.has-child.open').forEach((openItem) => {
    if (openItem !== parentItem) {
      openItem.classList.remove('open');
      const openTrigger = openItem.querySelector(':scope > a.wp-block-navigation-item__content');
      if (openTrigger) {
        openTrigger.setAttribute('aria-expanded', 'false');
      }
    }
  });

  parentItem.classList.toggle('open', !isAlreadyOpen);
  if (parentLink) {
    parentLink.setAttribute('aria-expanded', !isAlreadyOpen ? 'true' : 'false');
  }
});

const SUBMENU_ICON_SVG = `
  <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true" focusable="false">
    <path d="M1.50002 4L6.00002 8L10.5 4" stroke-width="1.5"></path>
  </svg>
`.trim();

const ensureMobileSubmenuIcons = (root = document) => {
  root.querySelectorAll(
    '.wp-block-navigation__responsive-container .has-child, .wp-block-navigation__overlay-container .has-child'
  ).forEach((item) => {
    if (item.querySelector(':scope > .wp-block-navigation__submenu-icon')) {
      return;
    }

    const trigger = item.querySelector(
      ':scope > a.wp-block-navigation-item__content, :scope > .wp-block-navigation-submenu__toggle'
    );
    const submenu = item.querySelector(':scope > .wp-block-navigation__submenu-container');
    if (!trigger || !submenu) {
      return;
    }

    const icon = document.createElement('span');
    icon.className = 'wp-block-navigation__submenu-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = SUBMENU_ICON_SVG;
    trigger.after(icon);
  });
};

document.addEventListener('DOMContentLoaded', () => {
  ensureMobileSubmenuIcons();
});

document.addEventListener('click', (event) => {
  const openButton = event.target.closest(
    'button.wp-block-navigation__responsive-container-open'
  );
  if (!openButton) {
    return;
  }

  requestAnimationFrame(() => {
    const openMenu = document.querySelector(
      '.wp-block-navigation__responsive-container.is-menu-open'
    );
    if (openMenu) {
      ensureMobileSubmenuIcons(openMenu);
    }
  });
});

const needsAnimations = () => {
  if (prefersReducedMotion) {
    return false;
  }

  return Boolean(
    document.querySelector('.wp-block-cover .wp-block-cover__image-background')
    || document.querySelector('.is-style-animatie .wp-block-column')
    || document.querySelector('.wp-block-media-text__media img[src*="DI-image-logo"], img.di-logo-animate, img[src*="DI-image-logo.svg"]')
  );
};

const initSeparatorReveal = () => {
  const separators = document.querySelectorAll('hr.wp-block-separator:not(.is-style-dots)');

  if (!separators.length || prefersReducedMotion) {
    return;
  }

  if (!('IntersectionObserver' in window)) {
    separators.forEach((separator) => separator.classList.add('is-inview'));
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) {
        return;
      }

      entry.target.classList.add('is-inview');
      observer.unobserve(entry.target);
    });
  }, {
    rootMargin: '0px 0px -25% 0px',
    threshold: 0,
  });

  separators.forEach((separator) => observer.observe(separator));
};

const bootAnimations = () => {
  if (!needsAnimations()) {
    return;
  }

  // Dynamic import keeps GSAP out of the initial main bundle.
  import(/* webpackChunkName: "animations" */ './animations')
    .then(({ initAnimations }) => initAnimations())
    .catch(() => {});
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootAnimations, { once: true });
  document.addEventListener('DOMContentLoaded', initSeparatorReveal, { once: true });
} else {
  bootAnimations();
  initSeparatorReveal();
}

// Hide filter is no results
document.addEventListener('facetwp-loaded', function () {
  if (typeof window.FWP === 'undefined') {
    return;
  }
  const totalRows = parseInt(window.FWP.settings.pager.total_rows, 10);
  const noResults = totalRows === 0;
  document.querySelectorAll('.hide-when-no-results').forEach(function (element) {
    element.style.display = noResults ? 'none' : '';
  });
});

// Maak echte checkboxes aan binnen het filter
function enhanceFacetCheckboxes() {
  const facets = document.querySelectorAll('.facetwp-type-checkboxes');
  facets.forEach(function (facet) {
      const facetName = facet.dataset.name;
      if (!facetName) {
        return;
      }
      const facetItems = facet.querySelectorAll('.facetwp-checkbox');
      facetItems.forEach(function (facetItem) {
          // Voorkom dat dezelfde checkbox meerdere keren wordt aangepast.
          if (facetItem.classList.contains('is-accessible')) {
            return;
          }
          const value = facetItem.dataset.value;
          const displayValue = facetItem.querySelector('.facetwp-display-value');
          const counter = facetItem.querySelector('.facetwp-counter');
          if (!value || !displayValue) {
            return;
          }
          const isChecked = facetItem.classList.contains('checked');
          const id = `facet-${facetName}-${value}`
              .toLowerCase()
              .replace(/[^a-z0-9-_]/g, '-');

          const input = document.createElement('input');
          input.type = 'checkbox';
          input.id = id;
          input.value = value;
          input.checked = isChecked;
          input.className = 'facetwp-native-checkbox';
          const label = document.createElement('label');
          label.htmlFor = id;
          label.className = 'facetwp-native-label';
          const labelText = document.createElement('span');
          labelText.className = 'facetwp-display-value';
          labelText.textContent = displayValue.textContent;
          label.appendChild(labelText);
          if (counter) {
              const labelCounter = document.createElement('span');
              labelCounter.className = 'facetwp-counter';
              labelCounter.textContent = counter.textContent;
              label.appendChild(labelCounter);
          }
          facetItem.innerHTML = '';
          facetItem.appendChild(input);
          facetItem.appendChild(label);
          facetItem.classList.add('is-accessible');
          input.addEventListener('click', function (event) {
              event.stopPropagation();
          });
          label.addEventListener('click', function (event) {
              event.stopPropagation();
          });
          input.addEventListener('change', function () {
              facetItem.classList.toggle('checked', input.checked);

              syncFacetState(facet);
          });
      });
  });
}

function syncFacetState(facet) {
  if (typeof window.FWP === 'undefined') {
      return;
  }
  const facetName = facet.dataset.name;
  if (!facetName) {
      return;
  }
  const checkedValues = Array.from(
      facet.querySelectorAll('.facetwp-native-checkbox:checked')
  ).map(function (checkbox) {
      return checkbox.value;
  });
  window.FWP.facets[facetName] = checkedValues;
}

function updateNoResultsState() {
  if (
      typeof window.FWP === 'undefined'
      || !window.FWP.settings
      || !window.FWP.settings.pager
  ) {
      return;
  }
  const totalRows = parseInt(
      window.FWP.settings.pager.total_rows,
      10
  );
  const noResults = totalRows === 0;
  document
      .querySelectorAll('.hide-when-no-results')
      .forEach(function (element) {
          element.hidden = noResults;
      });
}

document.addEventListener('facetwp-loaded', function () {
  enhanceFacetCheckboxes();
  updateNoResultsState();
});

document.addEventListener('click', function (event) {
  const applyButton = event.target.closest('.js-filter-apply');
  if (!applyButton) {
      return;
  }
  if (typeof window.FWP === 'undefined') {
      return;
  }
  window.FWP.refresh();
});
