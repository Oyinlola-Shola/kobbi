const path = require('path');
const { getDefaultConfig, mergeConfig } = require('@react-native/metro-config');

const monorepoRootDirectory = path.resolve(__dirname, '../..');

const config = {
  watchFolders: [monorepoRootDirectory],
};

module.exports = mergeConfig(getDefaultConfig(__dirname), config);
