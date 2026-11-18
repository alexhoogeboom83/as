// assets/build/config.js
'use strict';
const path = require('path');

// Probeer argv van Webpack binnen te krijgen; val anders terug op yargs of lege objecten
function getArgv(fallbackArgv) {
  try {
    if (fallbackArgv && typeof fallbackArgv === 'object') return fallbackArgv;
    // yargs is optioneel; alleen gebruiken als aanwezig
    try {
      // eslint-disable-next-line global-require
      return require('yargs').argv || {};
    } catch {
      return {};
    }
  } catch {
    return {};
  }
}

const { merge } = require('webpack-merge');
const desire = require('./util/desire');

// Dit is nu een fabriek die env/argv accepteert (zoals Webpack die doorgeeft)
module.exports = (env = {}, passedArgv = {}) => {
  const argv = getArgv(passedArgv);

  // Laad user config
  const userConfig = merge(
    desire(`${__dirname}/../config`),
    desire(`${__dirname}/../config-local`) ? desire(`${__dirname}/../config-local`) : {}
  );

  const isProduction = (argv && argv.mode) === 'production';

  const rootPath = (userConfig.paths && userConfig.paths.root)
    ? userConfig.paths.root
    : process.cwd();

  // ⬇️ CacheBusting pattern los uitlezen
  const cacheBustingPattern = userConfig.cacheBusting || '[name]';

  // ⬇️ Boolean op basis van pattern
  const cacheBustingEnabled = !!cacheBustingPattern;

  // Basispaden en instellingen
  const baseConfig = {
    open: true,
    copy: [
      {
        from: 'htaccess',
        to: '.htaccess',
        toType: 'file',
        noErrorOnMissing: true,
      },
      {
        from: 'fonts/**/*',
        to({ context, absoluteFilename }) {
          const relativePath = path.relative(path.join(context, 'fonts'), absoluteFilename);
          return `fonts/${relativePath}`;
        },
        noErrorOnMissing: true,
      },
      {
        from: 'images/static/**/*',
        to({ context, absoluteFilename }) {
          const relativePath = path.relative(path.join(context, 'images/static'), absoluteFilename);
          return `images/${relativePath}`;
        },
        noErrorOnMissing: true,
      },
      {
        from: 'videos/**/*',
        to({ context, absoluteFilename }) {
          const relativePath = path.relative(path.join(context, 'videos'), absoluteFilename);
          return `videos/${relativePath}`;
        },
        noErrorOnMissing: true,
      },
    ],
    proxyUrl: 'http://localhost:3000',
    cacheBusting: cacheBustingPattern,
    paths: {
      root: rootPath,
      assets: path.join(rootPath, 'assets'),
      dist: path.join(rootPath, 'dist'),
    },
    enabled: {
      sourceMaps: !isProduction,
      optimize: isProduction,
      cacheBusting: cacheBustingEnabled,
      watcher: !!argv.watch,
    },
    watch: [],
  };

  // ⬇️ Merge alles samen
  const cfg = merge(baseConfig, userConfig);

  const finalConfig = merge(cfg, {
    env: Object.assign(
      { production: isProduction, development: !isProduction },
      { mode: argv.mode } // <-- fix: geen string meer mergen
    ),
    publicPath: `${cfg.publicPath || '/wp-content/themes/as'}/${path.basename(cfg.paths.dist)}/`,
    manifest: {},
  });

  // ⬇️ Extra Sage-support (optioneel)
  if (process.env.NODE_ENV === undefined) {
    process.env.NODE_ENV = isProduction ? 'production' : 'development';
  }

  if (process.env.SAGE_DIST_PATH) {
    finalConfig.publicPath = process.env.SAGE_DIST_PATH;
  }

  return finalConfig;
};
