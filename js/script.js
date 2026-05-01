document.addEventListener('DOMContentLoaded', () => {
  initHeaderScroll();
  initHeaderBurger();
  initSwipers();
  initRaspisanieTabs();
  initFaqSpollers();
  initCampModal();
  initFancybox();
  initScrollAnimations();
});


/* ═══════════════════════════════════════
   HEADER SCROLL / HOVER
═══════════════════════════════════════ */

function initHeaderScroll() {
  const header = document.querySelector('.header');

  if (!header) return;

  const SCROLL_THRESHOLD = 50;
  const DESKTOP_BP = 1200;

  function isDesktop() {
    return window.innerWidth > DESKTOP_BP;
  }

  function updateHeaderState() {
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

    if (scrollTop >= SCROLL_THRESHOLD) {
      header.classList.add('scroll');
    } else {
      header.classList.remove('scroll');
    }
  }

  let scheduled = false;

  window.addEventListener(
    'scroll',
    () => {
      if (scheduled) return;

      scheduled = true;

      requestAnimationFrame(() => {
        updateHeaderState();
        scheduled = false;
      });
    },
    { passive: true }
  );

  header.addEventListener('mouseenter', () => {
    if (!isDesktop()) return;

    header.classList.add('header--hover');
  });

  header.addEventListener('mouseleave', () => {
    if (!isDesktop()) return;

    header.classList.remove('header--hover');
    updateHeaderState();
  });

  window.addEventListener('resize', () => {
    if (!isDesktop()) {
      header.classList.remove('header--hover');
    }

    updateHeaderState();
  });

  updateHeaderState();
}


/* ═══════════════════════════════════════
   HEADER BURGER
═══════════════════════════════════════ */

function initHeaderBurger() {
  const header = document.querySelector('.header');
  const burger = document.querySelector('.header__burger');
  const headerPanel = document.getElementById('header-nav');

  if (!header || !burger || !headerPanel) return;

  const DESKTOP_BP = 1200;

  function closeMenu() {
    header.classList.remove('_menu-open');
    burger.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('lock');
  }

  function openMenu() {
    header.classList.add('_menu-open');
    burger.setAttribute('aria-expanded', 'true');
    document.body.classList.add('lock');
  }

  function toggleMenu() {
    if (header.classList.contains('_menu-open')) {
      closeMenu();
    } else {
      openMenu();
    }
  }

  burger.addEventListener('click', toggleMenu);

  headerPanel.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      if (window.innerWidth < DESKTOP_BP) {
        closeMenu();
      }
    });
  });

  document.addEventListener('click', (event) => {
    if (window.innerWidth >= DESKTOP_BP) return;
    if (!header.classList.contains('_menu-open')) return;

    if (!header.contains(event.target)) {
      closeMenu();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeMenu();
    }
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth >= DESKTOP_BP) {
      closeMenu();
    }
  });
}


/* ═══════════════════════════════════════
   SWIPERS
═══════════════════════════════════════ */

let programmSwiper = null;
let postuplenieSwiper = null;
let programZanyatiaSwiper = null;
let preimushestvaSwiper = null;
let campSwiper = null;
let forestProSwiper = null;
let favoritSwiper = null;
let teamSwiper = null;
let gallerySwiper = null;
let raspisanieSwipers = [];

function initSwipers() {
  if (typeof Swiper === 'undefined') return;

  initProgrammSwiper();
  initPostuplenieSwiper();
  initProgramZanyatiaSwiper();
  initPreimushestvaSwiper();
  initCampSwiper();
  initForestProSwiper();
  initFavoritSwiper();
  initTeamSwiper();
  initGallerySwiper();
  initRaspisanieSwipers();

  window.addEventListener('resize', handleSwipersResize);
}

function handleSwipersResize() {
  initProgrammSwiper();
  initPreimushestvaSwiper();
  initCampSwiper();
  initForestProSwiper();
  updateRaspisanieSwipers();
}

function getBaseSwiperOptions() {
  return {
    loop: false,
    rewind: false,
    speed: 800,
    grabCursor: true,
    watchSlidesProgress: true,
    watchOverflow: true,
    observer: true,
    observeParents: true
  };
}


/* PROGRAMM */

function initProgrammSwiper() {
  const slider = document.querySelector('.swiper-programm');

  if (!slider || typeof Swiper === 'undefined') return;

  if (window.innerWidth >= 650) {
    if (programmSwiper) return;

    programmSwiper = new Swiper(slider, {
      ...getBaseSwiperOptions(),

      slidesPerView: 1.12,
      spaceBetween: 16,

      breakpoints: {
        650: {
          slidesPerView: 2.15,
          spaceBetween: 18
        },
        992: {
          slidesPerView: 3.15,
          spaceBetween: 20
        },
        1300: {
          slidesPerView: 3.5,
          spaceBetween: 12
        }
      }
    });

    return;
  }

  if (programmSwiper) {
    programmSwiper.destroy(true, true);
    programmSwiper = null;
  }
}


/* POSTUPLENIE */

function initPostuplenieSwiper() {
  const slider = document.querySelector('.swiper-postuplenie');

  if (!slider || typeof Swiper === 'undefined') return;
  if (postuplenieSwiper) return;

  postuplenieSwiper = new Swiper(slider, {
    ...getBaseSwiperOptions(),

    slidesPerView: 1.16,
    spaceBetween: 18,

    breakpoints: {
      650: {
        slidesPerView: 2,
        spaceBetween: 18
      },
      992: {
        slidesPerView: 3,
        spaceBetween: 20
      },
      1300: {
        slidesPerView: 4,
        spaceBetween: 24
      }
    }
  });
}


/* PROGRAMMA I ZANYATIA */

function initProgramZanyatiaSwiper() {
  const slider = document.querySelector('.swiper-program-zanyatia');

  if (!slider || typeof Swiper === 'undefined') return;
  if (programZanyatiaSwiper) return;

  programZanyatiaSwiper = new Swiper(slider, {
    ...getBaseSwiperOptions(),

    slidesPerView: 1.18,
    spaceBetween: 16,

    breakpoints: {
      650: {
        slidesPerView: 2.15,
        spaceBetween: 18
      },
      992: {
        slidesPerView: 3.15,
        spaceBetween: 18
      },
      1300: {
        slidesPerView: 4,
        spaceBetween: 16
      }
    }
  });
}


/* PREIMUSHESTVA */

function initPreimushestvaSwiper() {
  const slider = document.querySelector('.swiper-preimushestva');

  if (!slider || typeof Swiper === 'undefined') return;

  if (window.innerWidth < 992) {
    if (preimushestvaSwiper) return;

    preimushestvaSwiper = new Swiper(slider, {
      ...getBaseSwiperOptions(),

      slidesPerView: 1.14,
      spaceBetween: 14,

      breakpoints: {
        650: {
          slidesPerView: 2.1,
          spaceBetween: 16
        }
      }
    });

    return;
  }

  if (preimushestvaSwiper) {
    preimushestvaSwiper.destroy(true, true);
    preimushestvaSwiper = null;
  }
}


/* CAMP */

function initCampSwiper() {
  const slider = document.querySelector('.swiper-camp');

  if (!slider || typeof Swiper === 'undefined') return;

  if (window.innerWidth < 769) {
    if (campSwiper) return;

    campSwiper = new Swiper(slider, {
      ...getBaseSwiperOptions(),

      slidesPerView: 1.08,
      spaceBetween: 20,

      breakpoints: {
        480: {
          slidesPerView: 1.08,
          spaceBetween: 20
        }
      }
    });

    return;
  }

  if (campSwiper) {
    campSwiper.destroy(true, true);
    campSwiper = null;
  }
}


/* FOREST PRO */

function initForestProSwiper() {
  const slider = document.querySelector('.swiper-forest-pro');

  if (!slider || typeof Swiper === 'undefined') return;

  if (window.innerWidth < 992) {
    if (forestProSwiper) return;

    forestProSwiper = new Swiper(slider, {
      ...getBaseSwiperOptions(),

      slidesPerView: 1.12,
      spaceBetween: 14,

      breakpoints: {
        650: {
          slidesPerView: 2.1,
          spaceBetween: 14
        }
      }
    });

    return;
  }

  if (forestProSwiper) {
    forestProSwiper.destroy(true, true);
    forestProSwiper = null;
  }
}


/* FAVORIT */

function initFavoritSwiper() {
  const slider = document.querySelector('.swiper-favorit');

  if (!slider || typeof Swiper === 'undefined') return;
  if (favoritSwiper) return;

  favoritSwiper = new Swiper(slider, {
    ...getBaseSwiperOptions(),

    slidesPerView: 1.12,
    spaceBetween: 16,

    breakpoints: {
      650: {
        slidesPerView: 2.15,
        spaceBetween: 18
      },
      992: {
        slidesPerView: 3.15,
        spaceBetween: 20
      },
      1300: {
        slidesPerView: 3.5,
        spaceBetween: 12
      }
    }
  });
}


/* TEAM */

function initTeamSwiper() {
  const slider = document.querySelector('.swiper-team');

  if (!slider || typeof Swiper === 'undefined') return;
  if (teamSwiper) return;

  teamSwiper = new Swiper(slider, {
    ...getBaseSwiperOptions(),

    slidesPerView: 1.12,
    spaceBetween: 16,

    breakpoints: {
      0: {
        slidesPerView: 1.2,
        spaceBetween: 18
      },
      992: {
        slidesPerView: 3,
        spaceBetween: 20
      },
      1300: {
        slidesPerView: 3.5,
        spaceBetween: 12
      }
    }
  });
}


/* GALLERY */

function initGallerySwiper() {
  const slider = document.querySelector('.swiper-gallery');

  if (!slider || typeof Swiper === 'undefined') return;
  if (gallerySwiper) return;

  gallerySwiper = new Swiper(slider, {
    ...getBaseSwiperOptions(),

    slidesPerView: 'auto',
    spaceBetween: 16,
    freeMode: true,

    breakpoints: {
      768: {
        spaceBetween: 12
      },
      1300: {
        spaceBetween: 12
      }
    }
  });
}


/* RASPISANIE SWIPERS */

function initRaspisanieSwipers() {
  const sliders = document.querySelectorAll('.swiper-tabs');

  if (!sliders.length || typeof Swiper === 'undefined') return;

  sliders.forEach((slider) => {
    if (slider.classList.contains('swiper-initialized')) return;

    const swiper = new Swiper(slider, {
      ...getBaseSwiperOptions(),

      slidesPerView: 1.22,
      spaceBetween: 18,

      breakpoints: {
        650: {
          slidesPerView: 2.15,
          spaceBetween: 18
        },
        992: {
          slidesPerView: 3.15,
          spaceBetween: 20
        },
        1300: {
          slidesPerView: 4,
          spaceBetween: 12
        }
      }
    });

    raspisanieSwipers.push(swiper);
  });
}

function updateRaspisanieSwipers() {
  if (!raspisanieSwipers.length) return;

  raspisanieSwipers.forEach((swiper) => {
    if (!swiper || swiper.destroyed) return;

    swiper.update();
  });
}


/* ═══════════════════════════════════════
   RASPISANIE TABS
═══════════════════════════════════════ */

function initRaspisanieTabs() {
  const sections = document.querySelectorAll('.raspisanie');

  if (!sections.length) return;

  sections.forEach((section) => {
    const tabs = section.querySelectorAll('.tabs-raspisanie__tab');
    const contents = section.querySelectorAll('.tabs-content__tab');

    if (!tabs.length || !contents.length) return;

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const tabId = tab.getAttribute('data-tab');

        tabs.forEach((item) => {
          item.classList.remove('_active');
        });

        contents.forEach((content) => {
          content.classList.remove('_active');
        });

        tab.classList.add('_active');

        const currentContent = section.querySelector(`.tabs-content__tab[data-tab="${tabId}"]`);

        if (currentContent) {
          currentContent.classList.add('_active');
        }

        setTimeout(() => {
          raspisanieSwipers.forEach((swiper) => {
            if (!swiper || swiper.destroyed) return;

            swiper.update();
            swiper.slideTo(0, 0);
          });
        }, 50);
      });
    });
  });
}


/* ═══════════════════════════════════════
   CAMP MODAL
═══════════════════════════════════════ */

function initCampModal() {
  const modal = document.getElementById('campModal');

  if (!modal) return;

  const openButtons = document.querySelectorAll('[data-camp-modal]');
  const closeButtons = modal.querySelectorAll('[data-camp-close]');
  const popupItems = modal.querySelectorAll('[data-camp-popup]');

  function openModal(id) {
    popupItems.forEach((item) => {
      item.classList.remove('_active');
    });

    const currentPopup = modal.querySelector(`[data-camp-popup="${id}"]`);

    if (currentPopup) {
      currentPopup.classList.add('_active');
    }

    modal.classList.add('_active');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('camp-modal-lock');
  }

  function closeModal() {
    modal.classList.remove('_active');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('camp-modal-lock');

    popupItems.forEach((item) => {
      item.classList.remove('_active');
    });
  }

  openButtons.forEach((button) => {
    button.addEventListener('click', () => {
      const modalId = button.getAttribute('data-camp-modal');

      if (!modalId) return;

      openModal(modalId);
    });
  });

  closeButtons.forEach((button) => {
    button.addEventListener('click', closeModal);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modal.classList.contains('_active')) {
      closeModal();
    }
  });
}


/* ═══════════════════════════════════════
   FAQ SPOLLERS
═══════════════════════════════════════ */

function initFaqSpollers() {
  const spollers = document.querySelectorAll('.spoller');

  if (!spollers.length) return;

  spollers.forEach((spoller) => {
    const top = spoller.querySelector('.spoller__top');

    if (!top) return;

    top.addEventListener('click', () => {
      spoller.classList.toggle('_active');
    });
  });
}


/* ═══════════════════════════════════════
   FANCYBOX
═══════════════════════════════════════ */

function initFancybox() {
  if (typeof Fancybox === 'undefined') return;

  Fancybox.bind('[data-fancybox="gallery"]', {
    Thumbs: false,

    Images: {
      zoom: false
    },

    Toolbar: {
      display: {
        left: [],
        middle: [],
        right: ['close']
      }
    }
  });
}


/* ═══════════════════════════════════════
   SCROLL ANIMATIONS
═══════════════════════════════════════ */

function initScrollAnimations() {
  const animItems = document.querySelectorAll('._anim-items');

  if (!animItems.length) return;

  function getOffsetTop(element) {
    const rect = element.getBoundingClientRect();
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

    return rect.top + scrollTop;
  }

  function animOnScroll() {
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

    animItems.forEach((animItem) => {
      const animItemHeight = animItem.offsetHeight;
      const animItemOffset = getOffsetTop(animItem);
      const animStart = 6;

      let animItemPoint = window.innerHeight - animItemHeight / animStart;

      if (animItemHeight > window.innerHeight) {
        animItemPoint = window.innerHeight - window.innerHeight / animStart;
      }

      const isVisible =
        scrollTop > animItemOffset - animItemPoint &&
        scrollTop < animItemOffset + animItemHeight;

      if (isVisible) {
        if (!animItem.classList.contains('_active')) {
          animItem.classList.add('_active');
          animateNumbers(animItem);
        }
      } else if (!animItem.classList.contains('_anim-no-hide')) {
        animItem.classList.remove('_active');
      }
    });
  }

  let scheduled = false;

  window.addEventListener(
    'scroll',
    () => {
      if (scheduled) return;

      scheduled = true;

      requestAnimationFrame(() => {
        animOnScroll();
        scheduled = false;
      });
    },
    { passive: true }
  );

  window.addEventListener('resize', animOnScroll);

  setTimeout(animOnScroll, 300);
}


/* ═══════════════════════════════════════
   NUMBER ANIMATION
═══════════════════════════════════════ */

function animateNumbers(animItem) {
  if (!animItem) return;

  const startAttr = animItem.getAttribute('data-num-min');
  const endAttr = animItem.getAttribute('data-num-max');

  if (startAttr === null || endAttr === null) return;
  if (animItem.dataset.animated === 'true') return;

  const start = parseInt(startAttr, 10);
  const end = parseInt(endAttr, 10);

  if (Number.isNaN(start) || Number.isNaN(end)) return;

  animItem.dataset.animated = 'true';

  const duration = 2000;
  let startTimestamp = null;

  function step(timestamp) {
    if (!startTimestamp) {
      startTimestamp = timestamp;
    }

    const progress = Math.min((timestamp - startTimestamp) / duration, 1);
    const value = Math.floor(progress * (end - start) + start);

    animItem.textContent = value;

    if (progress < 1) {
      requestAnimationFrame(step);
    } else {
      animItem.textContent = end;
    }
  }

  requestAnimationFrame(step);
}