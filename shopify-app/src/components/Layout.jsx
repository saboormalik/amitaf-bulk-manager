import { Outlet, useNavigate, useLocation } from 'react-router-dom';
import { Frame, Navigation } from '@shopify/polaris';

function Layout() {
  const navigate = useNavigate();
  const location = useLocation();

  const navigationItems = [
    {
      label: 'Dashboard',
      onClick: () => navigate('/dashboard'),
      selected: location.pathname === '/dashboard',
    },
    {
      label: 'Export',
      onClick: () => navigate('/export'),
      selected: location.pathname === '/export',
    },
    {
      label: 'Import',
      onClick: () => navigate('/import'),
      selected: location.pathname === '/import',
    },
    {
      label: 'Backup',
      onClick: () => navigate('/backup'),
      selected: location.pathname === '/backup',
    },
    {
      label: 'Jobs',
      onClick: () => navigate('/jobs'),
      selected: location.pathname === '/jobs',
    },
  ];

  return (
    <Frame navigation={<Navigation location="/" navigationItems={navigationItems} />}>
      <Outlet />
    </Frame>
  );
}

export default Layout;
