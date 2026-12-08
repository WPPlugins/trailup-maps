const config = require('@wordpress/scripts/config/webpack.config');

module.exports = {
  ...config,
  entry: {
    'blocks/route-map/index': './src/blocks/route-map/index.ts',
    frontend: './src/frontend/index.ts',
    admin: './src/admin/index.tsx',
  },
};
