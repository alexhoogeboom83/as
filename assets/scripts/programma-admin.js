(function () {
  const root = document.getElementById('programma-gegevens');

  if (!root) {
    return;
  }

  const adres = root.querySelector('[data-adres]');
  const locatie = root.querySelectorAll('input[name="programma_locatie_type"]');

  function syncLocatie() {
    const selected = root.querySelector('input[name="programma_locatie_type"]:checked');
    if (!adres) {
      return;
    }
    adres.hidden = !(selected && selected.value === 'fysiek');
  }

  locatie.forEach(function (input) {
    input.addEventListener('change', syncLocatie);
  });
  syncLocatie();

  const adresZoeken = root.querySelector('#programma_adres_zoeken');
  const adresResultaten = root.querySelector('[data-adres-resultaten]');
  const adresStatus = root.querySelector('[data-adres-status]');
  const adresVeld = root.querySelector('#programma_locatie_adres');
  const adresGekozen = root.querySelector('[data-adres-gekozen]');
  const adresTekst = root.querySelector('[data-adres-tekst]');
  const adresWissen = root.querySelector('[data-adres-wissen]');
  let adresTimer = 0;
  let adresRequest = null;

  function setAdresStatus(message) {
    if (!adresStatus) {
      return;
    }
    adresStatus.hidden = message === '';
    adresStatus.textContent = message;
  }

  function hideAdresResultaten() {
    if (!adresResultaten || !adresZoeken) {
      return;
    }
    adresResultaten.hidden = true;
    adresResultaten.innerHTML = '';
    adresZoeken.setAttribute('aria-expanded', 'false');
  }

  function toonGekozenAdres(tekst) {
    if (!adresVeld || !adresGekozen || !adresTekst) {
      return;
    }
    adresVeld.value = tekst;
    adresTekst.textContent = tekst;
    adresGekozen.hidden = tekst === '';
    adresZoeken.value = '';
    hideAdresResultaten();
    setAdresStatus('');
  }

  function kiesAdres(id, label) {
    const url = new URL(programmaAdres.ajaxUrl);
    url.searchParams.set('action', 'programma_adres_zoeken');
    url.searchParams.set('nonce', programmaAdres.nonce);
    url.searchParams.set('id', id);
    setAdresStatus('Adres ophalen…');
    fetch(url.toString(), { credentials: 'same-origin' })
      .then(function (response) { return response.json(); })
      .then(function (payload) {
        const gekozen = payload && payload.success && payload.data.adres ? payload.data.adres : label;
        if (!gekozen) {
          setAdresStatus('Dit adres kon niet worden opgehaald.');
          return;
        }
        toonGekozenAdres(gekozen);
      })
      .catch(function () {
        if (label) {
          toonGekozenAdres(label);
          return;
        }
        setAdresStatus('Dit adres kon niet worden opgehaald.');
      });
  }

  function toonAdressen(items) {
    if (!adresResultaten || !adresZoeken) {
      return;
    }
    adresResultaten.innerHTML = '';
    if (!items.length) {
      hideAdresResultaten();
      setAdresStatus('Geen adres gevonden.');
      return;
    }
    items.forEach(function (item) {
      const li = document.createElement('li');
      const button = document.createElement('button');
      button.type = 'button';
      button.setAttribute('role', 'option');
      button.textContent = item.label;
      button.addEventListener('click', function () {
        kiesAdres(item.id, item.label);
      });
      li.appendChild(button);
      adresResultaten.appendChild(li);
    });
    adresResultaten.hidden = false;
    adresZoeken.setAttribute('aria-expanded', 'true');
    setAdresStatus('');
  }

  if (adresZoeken && window.programmaAdres) {
    adresZoeken.addEventListener('input', function () {
      window.clearTimeout(adresTimer);
      const term = adresZoeken.value.trim();
      if (adresRequest) {
        adresRequest.abort();
      }
      if (term.length < 3) {
        hideAdresResultaten();
        setAdresStatus('');
        return;
      }
      adresTimer = window.setTimeout(function () {
        const url = new URL(programmaAdres.ajaxUrl);
        url.searchParams.set('action', 'programma_adres_zoeken');
        url.searchParams.set('nonce', programmaAdres.nonce);
        url.searchParams.set('q', term);
        adresRequest = new AbortController();
        setAdresStatus('Zoeken…');
        fetch(url.toString(), { credentials: 'same-origin', signal: adresRequest.signal })
          .then(function (response) { return response.json(); })
          .then(function (payload) {
            toonAdressen(payload && payload.success && Array.isArray(payload.data) ? payload.data : []);
          })
          .catch(function (error) {
            if (error.name === 'AbortError') {
              return;
            }
            hideAdresResultaten();
            setAdresStatus('Het zoeken lukt nu niet.');
          });
      }, 250);
    });

    document.addEventListener('click', function (event) {
      if (!adres.contains(event.target)) {
        hideAdresResultaten();
      }
    });

    if (adresWissen) {
      adresWissen.addEventListener('click', function () {
        toonGekozenAdres('');
        adresZoeken.focus();
      });
    }
  }

  function bindRemove(row) {
    const button = row.querySelector('[data-verwijder]');
    if (!button) {
      return;
    }

    button.addEventListener('click', function () {
      const list = row.parentElement;
      row.remove();
      if (list && !list.querySelector('[data-rij]')) {
        addRow(list);
      }
      syncDuur();
    });
  }

  function addRow(list) {
    const template = document.getElementById(list.getAttribute('data-template'));
    if (!template || !template.content.firstElementChild) {
      return;
    }

    const row = template.content.firstElementChild.cloneNode(true);
    let nextIndex = 0;
    list.querySelectorAll('input[name^="programma_datums["]').forEach(function (input) {
      const match = input.name.match(/programma_datums\[(\d+)\]/);
      if (match) {
        nextIndex = Math.max(nextIndex, Number(match[1]) + 1);
      }
    });
    row.querySelectorAll('input[name*="__index__"]').forEach(function (input) {
      input.name = input.name.replace(/__index__/g, String(nextIndex));
    });
    list.appendChild(row);
    bindRemove(row);
    syncDuur();
  }

  root.querySelectorAll('[data-rijen]').forEach(function (list) {
    list.querySelectorAll('[data-rij]').forEach(bindRemove);

    const add = root.querySelector('[data-toevoegen="' + list.id + '"]');
    if (add) {
      add.addEventListener('click', function () {
        addRow(list);
      });
    }
  });

  const datums = root.querySelector('#programma-datums');
  const duur = root.querySelector('[data-duur]');

  function tijdMinuten(value) {
    const match = /^(\d{2}):(\d{2})$/.exec(value);
    if (!match) {
      return null;
    }
    return (Number(match[1]) * 60) + Number(match[2]);
  }

  function dagenTekst(days) {
    return days === 1 ? '1 dag' : days + ' dagen';
  }

  function minutenTekst(minutes) {
    if (minutes < 1) {
      return '';
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    const parts = [];

    if (hours === 1) {
      parts.push('1 uur');
    } else if (hours > 1) {
      parts.push(hours + ' uur');
    }

    if (rest === 1) {
      parts.push('1 minuut');
    } else if (rest > 1) {
      parts.push(rest + ' minuten');
    }

    return parts.length === 2 ? parts[0] + ' en ' + parts[1] : (parts[0] || '');
  }

  function syncDuur() {
    if (!duur || !datums) {
      return;
    }

    const days = new Set();
    let minutes = 0;

    datums.querySelectorAll('[data-rij]').forEach(function (row) {
      const datum = row.querySelector('input[type="date"]');
      const tijden = row.querySelectorAll('input[type="time"]');
      if (datum && datum.value) {
        days.add(datum.value);
      }
      const start = tijden[0] ? tijdMinuten(tijden[0].value) : null;
      const eind = tijden[1] ? tijdMinuten(tijden[1].value) : null;
      if (start !== null && eind !== null && eind > start) {
        minutes += eind - start;
      }
    });

    const dayCount = days.size;
    const time = minutenTekst(minutes);
    let tekst = '';

    if (dayCount > 1 && time) {
      tekst = dagenTekst(dayCount) + ', ' + time;
    } else if (dayCount > 1 || (dayCount === 1 && !time)) {
      tekst = dagenTekst(Math.max(1, dayCount));
    } else {
      tekst = time;
    }

    duur.textContent = tekst
      ? 'Duur: ' + tekst
      : 'De duur wordt berekend uit deze dagen en tijden.';
  }

  if (datums) {
    datums.addEventListener('input', syncDuur);
    datums.addEventListener('change', syncDuur);
  }
  syncDuur();

  const actieprijs = root.querySelector('#programma_actieprijs');
  const actieOpties = root.querySelector('[data-actieprijs-opties]');
  const actieDatum = root.querySelector('[data-actie-datum]');

  function syncActieprijs() {
    if (!actieprijs || !actieOpties) {
      return;
    }

    const hasPrijs = actieprijs.value.trim() !== '';
    actieOpties.hidden = !hasPrijs;

    const selected = root.querySelector('input[name="programma_actieprijs_type"]:checked');
    if (hasPrijs && !selected) {
      const vast = root.querySelector('input[name="programma_actieprijs_type"][value="vast"]');
      if (vast) {
        vast.checked = true;
      }
    }

    const type = root.querySelector('input[name="programma_actieprijs_type"]:checked');
    if (actieDatum) {
      actieDatum.hidden = !(type && type.value === 'datum');
    }
  }

  if (actieprijs) {
    actieprijs.addEventListener('input', syncActieprijs);
  }
  root.querySelectorAll('input[name="programma_actieprijs_type"]').forEach(function (input) {
    input.addEventListener('change', syncActieprijs);
  });
  syncActieprijs();

  const aantal = root.querySelector('#programma_aantal_plekken');
  const bezet = root.querySelector('#programma_plekken_bezet');
  const status = root.querySelector('[data-beschikbaarheid]');

  function syncBeschikbaarheid() {
    if (!status || !aantal) {
      return;
    }

    if (aantal.value === '') {
      status.hidden = true;
      return;
    }

    const totaal = Number(aantal.value);
    const gebruikt = bezet && bezet.value !== '' ? Number(bezet.value) : 0;
    const vrij = Math.max(0, totaal - (Number.isNaN(gebruikt) ? 0 : gebruikt));

    status.hidden = false;
    status.querySelector('[data-vrij]').textContent = String(vrij);
    status.querySelector('[data-totaal]').textContent = String(totaal);
    status.querySelector('[data-bezet]').textContent = String(Number.isNaN(gebruikt) ? 0 : gebruikt);
    status.classList.toggle('is-vol', vrij === 0);
  }

  if (aantal) {
    aantal.addEventListener('input', function () {
      const digits = aantal.value.replace(/\D/g, '');
      if (aantal.value !== digits) {
        aantal.value = digits;
      }
      syncBeschikbaarheid();
    });
  }
  if (bezet) {
    bezet.addEventListener('input', syncBeschikbaarheid);
  }
  syncBeschikbaarheid();
}());
