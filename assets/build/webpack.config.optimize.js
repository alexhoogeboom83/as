'use strict';

const _ImageminPluginMod = require('imagemin-webpack-plugin');
const ImageminPlugin =
  _ImageminPluginMod && _ImageminPluginMod.default
    ? _ImageminPluginMod.default
    : _ImageminPluginMod;

const _mozjpeg = require('imagemin-mozjpeg');
const imageminMozjpeg = _mozjpeg && _mozjpeg.default ? _mozjpeg.default : _mozjpeg;

module.exports = (env = {}, argv = {}) => {
  // config is een factory -> aanroepen
  const makeConfig = require('./config');
  const cfg = typeof makeConfig === 'function' ? makeConfig(env, argv) : makeConfig;

  // Guarded lookup (in watch-mode true; in prod meestal false)
  const isWatch = !!(cfg && cfg.enabled && cfg.enabled.watcher);

  return {
    plugins: [
      new ImageminPlugin({
        // Disabled: pngquant-bin quality parsing is broken with current imagemin stack.
        // Theme static images are already optimized/exported from design tooling.
        disable: true,

        pngquant: { quality: '65-90', speed: 4 },
        optipng:  { optimizationLevel: 2 },
        gifsicle: { optimizationLevel: 3 },

        svgo: {
          plugins: [
            { removeUnknownsAndDefaults: false },
            { cleanupIDs: false },
            { removeViewBox: false },
          ],
        },

        plugins: [
          imageminMozjpeg({
            quality: 75,
            progressive: true,
          }),
        ],
      }),
    ],

    // Webpack 5 ships with Terser; keep minimize on for production.
    optimization: {
      minimize: true,
    },
  };
};
