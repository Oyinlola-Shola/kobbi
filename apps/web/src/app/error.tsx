"use client";

type RootErrorBoundaryProperties = {
  error: Error & { digest?: string };
  reset: () => void;
};

export default function RootErrorBoundary({ reset }: RootErrorBoundaryProperties) {
  return (
    <main>
      <h1>Something went wrong</h1>
      <button type="button" onClick={reset}>
        Try again
      </button>
    </main>
  );
}
