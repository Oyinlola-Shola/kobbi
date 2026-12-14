import { Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { HomeIcon } from '../../../components/ui/icons/NavigationIcons';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import type { KobbiRoute } from '../../../app/routes/routeDefinitions';
import { AccountMenuRow } from '../../account/components/AccountMenuRow';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { workspaceStyles } from './DemoWorkspace';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';

const entries: { title: string; description: string; route: KobbiRoute }[] = [
  { title: 'Buyer dashboard', description: 'Demo orders, delivery tracking and activity', route: { name: 'BuyerDashboard' } },
  { title: 'Admin workspace', description: 'Demo reviewer with selected permissions', route: { name: 'Administration', role: 'admin' } },
  { title: 'Superadmin workspace', description: 'Demo administration and role management', route: { name: 'Administration', role: 'superadmin' } },
  { title: 'Activity history', description: 'Your visible demo event timeline', route: { name: 'Activity' } },
  { title: 'Messages and support', description: 'Demo user–store and buyer support', route: { name: 'Conversations', actor: 'buyer' } },
];

export function AccountWorkspaceEntries() {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const { mode } = useWorkspaceApis();
  const { session } = useAuthenticationSession();
  if (!session) {
    return null;
  }
  const visibleEntries = entries.filter(entry => {
    if (entry.route.name === 'Administration') {
      return mode === 'demo' && (entry.route.role === 'superadmin' ? session.demoRole === 'superadmin' : session.demoRole === 'admin' || session.demoRole === 'superadmin');
    }
    return true;
  });
  return (
    <View style={workspaceStyles.actions}>
      <Text style={[workspaceStyles.heading, { color: colors.text }]}>Your workspaces</Text>
      {visibleEntries.map(entry => (
        <AccountMenuRow key={entry.title} title={entry.title} description={mode === 'demo' ? entry.description : 'Open your server-provided workspace'}
          icon={<HomeIcon color={colors.text} size={22} />} iconBackgroundColor={colors.pastelMint}
          onPress={() => {
            const route = entry.route;
            if ((route.name === 'Activity' || route.name === 'Conversations') && (session.demoRole === 'admin' || session.demoRole === 'superadmin')) {
              navigation.navigate({ ...route, actor: session.demoRole });
            } else {
              navigation.navigate(route);
            }
          }} />
      ))}
      {session.managedStoreSlugs.map(storeSlug => (
        <AccountMenuRow key={storeSlug} title={`Seller dashboard: ${storeSlug}`}
          description={mode === 'demo' ? 'Open this store’s demo workspace' : 'Open this store’s workspace'}
          icon={<HomeIcon color={colors.text} size={22} />} iconBackgroundColor={colors.pastelMint}
          onPress={() => navigation.navigate({ name: 'SellerDashboard', storeSlug })} />
      ))}
    </View>
  );
}
