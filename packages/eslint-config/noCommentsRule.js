export const noCommentsRule = {
  meta: {
    type: "suggestion",
    docs: {
      description: "Disallow every form of source code comment in Kobbi code.",
    },
    schema: [],
    messages: {
      commentNotAllowed: "Comments are not allowed in Kobbi source code. Document behaviour in docs/ instead.",
    },
  },
  create(ruleContext) {
    return {
      Program() {
        for (const comment of ruleContext.sourceCode.getAllComments()) {
          ruleContext.report({ loc: comment.loc, messageId: "commentNotAllowed" });
        }
      },
    };
  },
};
