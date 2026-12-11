import { noCommentsRule } from "./noCommentsRule.js";

const kobbiEslintPlugin = {
  rules: {
    "no-comments": noCommentsRule,
  },
};

const kobbiEslintConfig = [
  {
    plugins: {
      kobbi: kobbiEslintPlugin,
    },
    rules: {
      "kobbi/no-comments": "error",
    },
  },
];

export default kobbiEslintConfig;
