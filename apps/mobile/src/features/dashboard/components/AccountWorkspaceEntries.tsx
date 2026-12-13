import { Text, View } from 'react-native';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { HomeIcon } from '../../../components/ui/icons/NavigationIcons';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import type { KobbiRoute } from '../../../app/routes/routeDefinitions';
import { AccountMenuRow } from '../../account/components/AccountMenuRow';
import { useWorkspaceApis } from '../../../app/providers/WorkspaceApiProvider';
import { workspaceStyles } from './DemoWorkspace';

const entries: { title: string; description: string; route: KobbiRoute }[] = [
  { title: 'Buyer dashboard', description: 'Demo orders, delivery tracking and activity', route: { name: 'BuyerDashboard' } },
  { title: 'Seller dashboard', description: 'Demo workspace scoped to ADIRE ATELIER', route: { name: 'SellerDashboard', storeSlug: 'adire-atelier' } },
  { title: 'Admin workspace', description: 'Demo reviewer with selected permissions', route: { name: 'Administration', role: 'admin' } },
  { title: 'Superadmin workspace', description: 'Demo administration and role management', route: { name: 'Administration', role: 'superadmin' } },
  { title: 'Activity history', description: 'Your visible demo event timeline', route: { name: 'Activity' } },
  { title: 'Messages and support', description: 'Demo user–store and buyer support', route: { name: 'Conversations', actor: 'buyer' } },
];

export function AccountWorkspaceEntries() {
  const { colors } = useKobbiTheme();
  const navigation = useKobbiNavigation();
  const { mode } = useWorkspaceApis();
  const visibleEntries = mode === 'demo' ? entries : entries.filter(entry => ['BuyerDashboard', 'Activity', 'Conversations'].includes(entry.route.name));
  return (
    <View style={workspaceStyles.actions}>
      <Text style={[workspaceStyles.heading, { color: colors.text }]}>{mode === 'demo' ? 'Demo workspaces' : 'Workspaces'}</Text>
      {mode === 'demo' ? <Text style={[workspaceStyles.body, { color: colors.mutedText }]}>All entries are available without signing in. These are not real access grants.</Text> : null}
      {visibleEntries.map(entry => (
        <AccountMenuRow key={entry.title} title={entry.title} description={mode === 'demo' ? entry.description : 'Open your server-provided workspace'}
          icon={<HomeIcon color={colors.text} size={22} />} iconBackgroundColor={colors.pastelMint}
          onPress={() => navigation.navigate(entry.route)} />
      ))}
    </View>
  );
}
