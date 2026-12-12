const path = require('path');
const { getDefaultConfig, mergeConfig } = require('@react-native/metro-config');

const mobileApplicationDirectory = __dirname;
const monorepoRootDirectory = path.resolve(mobileApplicationDirectory, '../..');

const config = {
  watchFolders: [monorepoRootDirectory, path.resolve(monorepoRootDirectory, 'packages')],
  resolver: {
    nodeModulesPaths: [
      path.resolve(mobileApplicationDirectory, 'node_modules'),
      path.resolve(monorepoRootDirectory, 'node_modules'),
    ],
    unstable_enablePackageExports: true,
  },
};

module.exports = mergeConfig(getDefaultConfig(mobileApplicationDirectory), config);
