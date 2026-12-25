import { redirect } from "next/navigation";

export default async function HomePage({
  params,
}: {
  params: Promise<{ locale: string }>;
}) {
  const { locale } = await params;
  const prefix = locale === "fr" ? "" : `/${locale}`;
  redirect(`${prefix}/login`);
}
