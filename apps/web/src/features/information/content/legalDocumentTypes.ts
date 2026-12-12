export type LegalDocumentSection = {
  identifier: string;
  heading: string;
  paragraphs: string[];
};

export type LegalDocument = {
  title: string;
  summary: string;
  sections: LegalDocumentSection[];
};
