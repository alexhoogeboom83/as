(function () {
  const input = document.getElementById('case_klant_foto');
  const preview = document.getElementById('case-klant-preview');
  const choose = document.getElementById('case-klant-kies');
  const remove = document.getElementById('case-klant-verwijder');

  if (!input || !preview || !choose || !remove || !window.wp || !wp.media) {
    return;
  }

  let frame = null;

  function show(url) {
    preview.innerHTML = '';

    if (!url) {
      remove.hidden = true;
      return;
    }

    const image = document.createElement('img');
    image.src = url;
    image.alt = '';
    preview.appendChild(image);
    remove.hidden = false;
  }

  choose.addEventListener('click', function (event) {
    event.preventDefault();

    if (frame) {
      frame.open();
      return;
    }

    frame = wp.media({
      title: 'Foto klant',
      button: { text: 'Gebruik deze foto' },
      library: { type: 'image' },
      multiple: false,
    });

    frame.on('select', function () {
      const attachment = frame.state().get('selection').first().toJSON();
      const size = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium : null;
      input.value = String(attachment.id || '');
      show(size ? size.url : attachment.url);
    });

    frame.open();
  });

  remove.addEventListener('click', function (event) {
    event.preventDefault();
    input.value = '';
    show('');
  });
}());
