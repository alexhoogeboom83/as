// assets/build/webpack.config.js
'use strict';

const path = require('path');
const webpack = require('webpack');
const { merge, mergeWithCustomize, customizeArray } = require('webpack-merge');
const { CleanWebpackPlugin } = require('clean-webpack-plugin');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const StyleLintPlugin = require('stylelint-webpack-plugin');
const CopyPlugin = require('copy-webpack-plugin');
const ESLintPlugin = require('eslint-webpack-plugin');
const FriendlyErrorsWebpackPlugin = require('@soda/friendly-errors-webpack-plugin');
const { BundleAnalyzerPlugin } = require('webpack-bundle-analyzer');
const desire = require('./util/desire');

// Belangrijk: ./config exporteert nu een fabriek (env, argv) => config
const createConfig = require('./config');

module.exports = (env, argv) => {
  const config = createConfig(env, argv);

  // webpack-assets-manifest: veilig importeren voor CJS/ESM varianten
  let WebpackAssetsManifest;
  try {
    // eslint-disable-next-line global-require
    const WAM = require('webpack-assets-manifest');
    WebpackAssetsManifest = (WAM && (WAM.default || WAM.WebpackAssetsManifest || WAM));
  } catch {
    WebpackAssetsManifest = null;
  }

  const assetsFilenames = config.enabled.cacheBusting ? config.cacheBusting : '[name]';

  let webpackConfig = {
    context: config.paths.assets,
    entry: config.entry,
    devtool: config.enabled.watcher ? 'source-map' : false,

    target: ['web', 'es2019'],
    output: {
      path: config.paths.dist,
      publicPath: config.publicPath,
      filename: `scripts/${assetsFilenames}.js`,
      chunkFilename: `scripts/${assetsFilenames}.js`,
      environment: {
        arrowFunction: true,
        const: true,
        destructuring: true,
        forOf: true,
        dynamicImport: true,
      },
    },

    cache: {
      type: 'filesystem',
      buildDependencies: { config: [__filename] },
    },

    stats: 'minimal',
    performance: { maxEntrypointSize: 512000, maxAssetSize: 512000 },

    module: {
      rules: [
        {
          enforce: 'pre',
          test: /\.(js|s?[ca]ss)$/,
          include: config.paths.assets,
          loader: 'import-glob',
        },
        {
          test: /\.js$/,
          exclude: (absPath) => {
            const isNodeModules = /node_modules/.test(absPath);
            const isWhitelistedNM = /node_modules[/\\](bootstrap|foundation-sites)/.test(absPath);
            if (isNodeModules && !isWhitelistedNM) return true;
            return false;
          },
          use: [{
            loader: 'babel-loader',
            options: {
              presets: [
                ['@babel/preset-env', {
                  targets: { esmodules: true },
                  bugfixes: true,
                  useBuiltIns: false,
                  exclude: [
                    '@babel/plugin-transform-regenerator',
                    '@babel/plugin-transform-spread',
                  ],
                }],
              ],
            },
          }],
        },
        {
          test: /\.css$/,
          include: config.paths.assets,
          use: [
            MiniCssExtractPlugin.loader,
            { loader: 'css-loader', options: { sourceMap: config.enabled.sourceMaps } },
            {
              loader: 'postcss-loader',
              options: {
                postcssOptions: { config: path.join(__dirname, 'postcss.config.js'), ctx: config },
                sourceMap: config.enabled.sourceMaps,
              },
            },
          ],
        },
        {
          test: /\.scss$/,
          use: [
            MiniCssExtractPlugin.loader,
            { loader: 'css-loader', options: { sourceMap: config.enabled.sourceMaps } },
            {
              loader: 'postcss-loader',
              options: {
                postcssOptions: { config: path.join(__dirname, 'postcss.config.js'), ctx: config },
                sourceMap: config.enabled.sourceMaps,
              },
            },
            { loader: 'resolve-url-loader', options: { sourceMap: config.enabled.sourceMaps } },
            { loader: 'sass-loader', options: { sassOptions: { sourceComments: true }, sourceMap: true } },
          ],
        },
        {
          test: /\.(ttf|otf|eot|woff2?|png|jpe?g|gif|svg|ico)$/,
          include: config.paths.assets,
          exclude: [path.resolve(config.paths.assets, 'images/static')],
          loader: 'url-loader',
          options: { limit: 4096, name: `[path]${assetsFilenames}.[ext]` },
        },
        {
          test: /\.(ttf|otf|eot|woff2?|png|jpe?g|gif|svg|ico)$/,
          include: /node_modules/,
          loader: 'url-loader',
          options: { limit: 4096, outputPath: 'vendor/', name: `[path]${assetsFilenames}.[ext]` },
        },
      ],
    },

    resolve: { modules: [config.paths.assets, 'node_modules'], enforceExtension: false },

    externals: { jquery: 'jQuery' },

    plugins: [
      new ESLintPlugin({
        failOnWarning: false,
        failOnError: true,
        context: config.paths.assets,
        files: ['**/*.{js,jsx,ts,tsx}'],
        exclude: ['**/*.min.js', 'vendor/**', 'node_modules/**'],
        overrideConfig: {
          parser: require.resolve('@babel/eslint-parser'),
          parserOptions: {
            requireConfigFile: false,
            babelOptions: {
              presets: [require.resolve('@babel/preset-env')],
            },
            ecmaVersion: 2022,
            sourceType: 'module',
          },
        },
      }),
      new CleanWebpackPlugin({ cleanOnceBeforeBuildPatterns: [config.paths.dist], verbose: false }),
      new CopyPlugin({ patterns: [...config.copy] }),
      new webpack.ProvidePlugin({
        $: 'jquery',
        jQuery: 'jquery',
        'window.jQuery': 'jquery',
        Popper: 'popper.js/dist/umd/popper.js',
      }),
      new webpack.LoaderOptionsPlugin({
        minimize: config.enabled.optimize,
        debug: config.enabled.watcher,
        stats: { colors: true },
      }),
      new webpack.LoaderOptionsPlugin({
        test: /\.s?css$/,
        options: { output: { path: config.paths.dist }, context: config.paths.assets },
      }),
      new MiniCssExtractPlugin({ filename: `styles/${assetsFilenames}.css` }),
      new StyleLintPlugin({ failOnError: !config.enabled.watcher, syntax: 'scss' }),
      new FriendlyErrorsWebpackPlugin(),
    ],
  };

// Extra presets
 if (config.enabled.optimize) {
      const optimizeFactory = require('./webpack.config.optimize');
      const optimizePart = (typeof optimizeFactory === 'function')
        ? optimizeFactory(env, argv)
        : optimizeFactory;
      webpackConfig = merge(webpackConfig, optimizePart);
    }

  // Manifest alleen toevoegen als cacheBusting aan staat en de plugin als constructor beschikbaar is
  if (config.enabled.cacheBusting) {
    if (typeof WebpackAssetsManifest === 'function') {
      webpackConfig.plugins.push(new WebpackAssetsManifest({
        output: 'assets.json',
        space: 2,
        writeToDisk: false,
        assets: config.manifest,
        replacer: require('./util/assetManifestsFormatter'),
        contextRelativeKeys: true,
        customize(entry) {
          if (entry.key.includes('images/static/')) {
            return { key: entry.key.replace('images/static/', 'images/'), value: entry.value };
          }
          if (entry.key.includes('fonts/fonts/')) {
            return { key: entry.key.replace('fonts/fonts/', 'fonts/'), value: entry.value };
          }
          return entry;
        },
      }));
    } else {
      // Optioneel: log éénmalig een waarschuwing, maar breek de build niet af
      console.warn('[webpack] webpack-assets-manifest niet als constructor beschikbaar; manifest plugin overgeslagen.');
    }
  }

  if (config.enabled.watcher) {
    webpackConfig.entry = require('./util/addHotMiddleware')(webpackConfig.entry);
    webpackConfig = merge(webpackConfig, require('./webpack.config.watch'));
  }

  if (config.enabled.optimize && process.env.ANALYZE === 'true') {
    webpackConfig.plugins.push(new BundleAnalyzerPlugin());
  }

  // Laatste merge met optionele preset
  return mergeWithCustomize({
    customizeArray: customizeArray({ 'module.rules': 'replace' }),
  })(
    webpackConfig,
    desire(`${__dirname}/webpack.config.preset`) ? desire(`${__dirname}/webpack.config.preset`) : {}
  );
};
