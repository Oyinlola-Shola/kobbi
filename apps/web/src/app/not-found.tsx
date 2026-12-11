import Link from "next/link";

export default function RootNotFound() {
  return (
    <main>
      <h1>Page not found</h1>
      <Link href="/">Return to the marketplace</Link>
    </main>
  );
}
