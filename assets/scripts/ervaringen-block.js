(function (wp) {
  const { registerBlockType, getBlockType, unregisterBlockType } = wp.blocks;
  const { createElement: el, Fragment } = wp.element;
  const { InspectorControls } = wp.blockEditor;
  const { PanelBody, SelectControl, Button } = wp.components;
  const { useSelect } = wp.data;
  const { __ } = wp.i18n;
  const ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;

  function titelVan(item) {
    if (!item || !item.title) {
      return '';
    }

    const titel = item.title.rendered || item.title.raw || '';
    return wp.htmlEntities ? wp.htmlEntities.decodeEntities(titel) : titel;
  }

  function Edit({ attributes, setAttributes }) {
    const ids = Array.isArray(attributes.ids) ? attributes.ids.map((id) => Number(id)) : [];
    const ervaringen = useSelect((select) => select('core').getEntityRecords('postType', 'ervaring', {
      per_page: 100,
      status: 'publish',
      orderby: 'title',
      order: 'asc',
    }), []);
    const lijst = Array.isArray(ervaringen) ? ervaringen : [];
    const gekozen = new Set(ids);
    const opties = [{ label: __('Kies een ervaring', 'as'), value: '' }].concat(
      lijst
        .filter((item) => !gekozen.has(item.id))
        .map((item) => ({ label: titelVan(item), value: String(item.id) }))
    );

    function zetIds(volgende) {
      setAttributes({ ids: volgende });
    }

    function verplaats(index, richting) {
      const doel = index + richting;
      if (doel < 0 || doel >= ids.length) {
        return;
      }

      const volgende = ids.slice();
      const huidig = volgende[index];
      volgende[index] = volgende[doel];
      volgende[doel] = huidig;
      zetIds(volgende);
    }

    const blok = wp.blockEditor.useBlockProps({ className: 'ervaringen-blok' });

    return el(
      Fragment,
      null,
      el(
        InspectorControls,
        null,
        el(
          PanelBody,
          { title: __('Ervaringen', 'as'), initialOpen: true },
          lijst.length === 0
            ? el('p', null, __('Publiceer eerst een ervaring via het menu Ervaringen.', 'as'))
            : el(SelectControl, {
              label: __('Ervaring toevoegen', 'as'),
              value: '',
              options: opties,
              onChange(value) {
                const id = parseInt(value, 10);
                if (!id) {
                  return;
                }
                zetIds(ids.concat([id]));
              },
            }),
          ids.map((id, index) => {
            const item = lijst.find((entry) => entry.id === id);

            return el(
              'div',
              { key: id, className: 'ervaringen-blok__regel' },
              el('strong', null, item ? titelVan(item) : `${__('Ervaring', 'as')} ${id}`),
              el(
                'div',
                { className: 'ervaringen-blok__acties' },
                el(Button, {
                  variant: 'secondary',
                  disabled: index === 0,
                  onClick() {
                    verplaats(index, -1);
                  },
                }, __('Omhoog', 'as')),
                el(Button, {
                  variant: 'secondary',
                  disabled: index === ids.length - 1,
                  onClick() {
                    verplaats(index, 1);
                  },
                }, __('Omlaag', 'as')),
                el(Button, {
                  variant: 'link',
                  isDestructive: true,
                  onClick() {
                    zetIds(ids.filter((huidig) => huidig !== id));
                  },
                }, __('Verwijderen', 'as'))
              )
            );
          })
        )
      ),
      el(
        'div',
        blok,
        ids.length
          ? el(ServerSideRender, { block: 'as/ervaringen', attributes: { ids } })
          : el('p', { className: 'ervaringen-blok__leeg' }, __('Kies een of meer ervaringen in de zijbalk.', 'as'))
      )
    );
  }

  if (getBlockType('as/ervaringen')) {
    unregisterBlockType('as/ervaringen');
  }

  registerBlockType('as/ervaringen', {
    title: __('Ervaringen', 'as'),
    description: __('Toon een of meer ervaringen op deze pagina.', 'as'),
    category: 'text',
    icon: 'format-quote',
    keywords: [__('ervaring', 'as'), __('review', 'as')],
    attributes: {
      ids: {
        type: 'array',
        default: [],
        items: { type: 'number' },
      },
    },
    supports: {
      html: false,
      align: ['wide', 'full'],
      multiple: true,
    },
    edit: Edit,
    save() {
      return null;
    },
  });

  let stop = () => {};

  stop = wp.data.subscribe(() => {
    const editor = wp.data.select('core/editor');
    if (!editor || typeof editor.getCurrentPostType !== 'function') {
      return;
    }

    const type = editor.getCurrentPostType();
    if (!type) {
      return;
    }

    stop();

    if (type !== 'page' && type !== 'post' && getBlockType('as/ervaringen')) {
      unregisterBlockType('as/ervaringen');
    }
  });
}(window.wp));
