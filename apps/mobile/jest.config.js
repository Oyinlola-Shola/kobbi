module.exports = {
  preset: '@react-native/jest-preset',
  setupFiles: ['<rootDir>/jest.setup.js'],
  testTimeout: 20000,
  transformIgnorePatterns: [
    'node_modules/(?!((jest-)?react-native|@react-native(-community)?|react-native-safe-area-context|@kobbi)/)',
  ],
  moduleNameMapper: {
    '^@kobbi/api-contracts$': '<rootDir>/../../packages/api-contracts/src/index.ts',
    '^@kobbi/mock-catalog$': '<rootDir>/../../packages/mock-catalog/src/index.ts',
    '^@kobbi/shared-types$': '<rootDir>/../../packages/shared-types/src/index.ts',
  },
};
