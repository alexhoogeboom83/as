import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const DI_LOGO_SLOT = 29.988;

/**
 * Inline the DI logo SVG and rotate its four shapes clockwise within ~5s.
 * Cycle: TL→TR→BR→BL→TL (bottom-left returns to top-left).
 */
async function initDiLogoSwap() {
  const img = document.querySelector(
    '.wp-block-media-text__media img[src*="DI-image-logo"], img.di-logo-animate, img[src*="DI-image-logo.svg"]'
  );
  if (!img || img.dataset.diLogoReady === '1') {
    return;
  }

  let svg;
  try {
    const response = await fetch(img.currentSrc || img.src, { credentials: 'same-origin' });
    if (!response.ok) {
      return;
    }
    const markup = await response.text();
    const parser = new DOMParser();
    const doc = parser.parseFromString(markup, 'image/svg+xml');
    svg = doc.querySelector('svg');
  } catch (error) {
    return;
  }

  if (!svg || svg.querySelector('parsererror')) {
    return;
  }

  svg.classList.add('di-logo-svg');
  svg.setAttribute('role', 'img');
  if (img.alt) {
    svg.setAttribute('aria-label', img.alt);
  } else {
    svg.setAttribute('aria-hidden', 'true');
  }
  svg.removeAttribute('width');
  svg.removeAttribute('height');
  svg.style.width = '100%';
  svg.style.height = 'auto';
  svg.style.display = 'block';
  svg.style.overflow = 'visible';

  const byFill = {
    blue: svg.querySelector('path[fill="#3F88C5"]'),
    red: svg.querySelector('path[fill="#D72638"]'),
    orange: svg.querySelector('path[fill="#F49D37"]'),
    pink: svg.querySelector('path[fill="#DF6487"]'),
  };

  if (!byFill.blue || !byFill.red || !byFill.orange || !byFill.pink) {
    return;
  }

  const wrap = (path, name) => {
    const group = document.createElementNS('http://www.w3.org/2000/svg', 'g');
    group.classList.add('di-logo-shape', `di-logo-shape--${name}`);
    path.parentNode.insertBefore(group, path);
    group.appendChild(path);
    return group;
  };

  // Home slots: TL, TR, BR, BL
  const shapes = [
    wrap(byFill.blue, 'blue'),
    wrap(byFill.red, 'red'),
    wrap(byFill.orange, 'orange'),
    wrap(byFill.pink, 'pink'),
  ];

  const slots = [
    { x: 0, y: 0 },
    { x: DI_LOGO_SLOT, y: 0 },
    { x: DI_LOGO_SLOT, y: DI_LOGO_SLOT },
    { x: 0, y: DI_LOGO_SLOT },
  ];

  img.dataset.diLogoReady = '1';
  img.replaceWith(svg);

  gsap.set(shapes, { x: 0, y: 0, transformOrigin: '0 0' });

  // One full clockwise loop (TL→TR→BR→BL→TL) in exactly 4s.
  const totalDuration = 4;
  const steps = 4;
  const stepDuration = totalDuration / steps;
  const tl = gsap.timeline({ defaults: { ease: 'power2.inOut' } });

  for (let step = 1; step <= steps; step += 1) {
    shapes.forEach((shape, homeIndex) => {
      const target = (homeIndex + step) % steps;
      tl.to(
        shape,
        {
          x: slots[target].x - slots[homeIndex].x,
          y: slots[target].y - slots[homeIndex].y,
          duration: stepDuration,
        },
        (step - 1) * stepDuration
      );
    });
  }
}

export function initAnimations() {
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (prefersReducedMotion) {
    return;
  }

  const firstCover = document.querySelector('.wp-block-cover');
  const coverImage = firstCover
    ? firstCover.querySelector('.wp-block-cover__image-background')
    : null;

  if (coverImage) {
    const runCover = () => {
      gsap.set(coverImage, { scale: 1, transformOrigin: 'center center' });
      gsap.to(coverImage, {
        scale: 1.2,
        duration: 3,
        ease: 'power1.inOut',
        yoyo: false,
        repeat: 0,
        force3D: true,
      });
    };

    if (document.readyState === 'complete') {
      runCover();
    } else {
      window.addEventListener('load', runCover, { once: true });
    }
  }

  initDiLogoSwap();

  const staggerColumns = gsap.utils.toArray('.is-style-animatie .wp-block-column');
  if (!staggerColumns.length) {
    return;
  }

  gsap.defaults({ ease: 'none' });
  gsap.set(staggerColumns, { opacity: 0, y: 100 });
  ScrollTrigger.batch(staggerColumns, {
    start: 'top 80%',
    onEnter: (batch) => {
      gsap.to(batch, {
        opacity: 1,
        y: 0,
        stagger: { each: 0.15 },
      });

      batch.forEach((el) => {
        ScrollTrigger.getAll().forEach((st) => {
          if (st.trigger === el) {
            st.kill();
          }
        });
      });
    },
  });
  ScrollTrigger.addEventListener('refreshInit', () => gsap.set(staggerColumns, { y: 0 }));
}
