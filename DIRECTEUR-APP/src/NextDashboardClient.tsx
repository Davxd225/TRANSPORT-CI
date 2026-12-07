import dynamic from 'next/dynamic';

const DashboardApp = dynamic(() => import('./App'), { ssr: false });

export default function DashboardClient() {
  return <DashboardApp />;
}
