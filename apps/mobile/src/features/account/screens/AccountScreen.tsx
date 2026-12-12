import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useKobbiNavigation } from '../../../app/navigation/NavigationContext';
import { useAuthenticationSession } from '../../../app/providers/AuthenticationSessionProvider';
import { HeartIcon } from '../../../components/ui/icons/ActionIcons';
import { BagIcon, ExploreIcon, HomeIcon } from '../../../components/ui/icons/NavigationIcons';
import { KobbiBrandMark } from '../../../components/ui/KobbiBrandMark';
import { PillButton } from '../../../components/ui/PillButton';
import { radii, spacing, typography } from '../../../styles/designTokens';
import { useKobbiTheme } from '../../../styles/useKobbiTheme';
import { AccountMenuRow } from '../components/AccountMenuRow';

export function AccountScreen() {
  const { colors } = useKobbiTheme();
  const insets = useSafeAreaInsets();
  const navigation = useKobbiNavigation();
  const { session, signOut } = useAuthenticationSession();

  return (
    <ScrollView contentContainerStyle={[styles.content, { paddingTop: insets.top + spacing.large }]} testID="account-screen">
      <Text accessibilityRole="header" style={[typography.display, { color: colors.text }]}>
        {session ? `Hi, ${session.displayName}` : 'Account'}
      </Text>
      {session ? (
        <Text style={[typography.body, { color: colors.mutedText }]}>Signed in as {session.email}</Text>
      ) : (
        <View style={[styles.welcome, { backgroundColor: colors.brandSoft }]}>
          <KobbiBrandMark size={40} />
          <Text style={[styles.welcomeTitle, { color: colors.text }]}>Sign in to track orders and check out</Text>
          <Text style={[styles.welcomeText, { color: colors.mutedText }]}>Your payments stay protected in escrow until you confirm delivery.</Text>
          <PillButton label="Sign in" onPress={() => navigation.navigate({ name: 'SignIn' })} style={styles.fullWidth} />
          <PillButton label="Create account" tone="soft" onPress={() => navigation.navigate({ name: 'CreateAccount' })} style={styles.fullWidth} />
        </View>
      )}
      <View style={styles.menu}>
        <AccountMenuRow title="Orders" description="Track deliveries and confirm receipt" iconBackgroundColor={colors.pastelPeach} icon={<BagIcon color={colors.text} size={22} />} onPress={() => navigation.navigate({ name: 'Orders' })} />
        <AccountMenuRow
          title="Saved items"
          description="Products you saved for later"
          iconBackgroundColor={colors.pastelRose}
          icon={<HeartIcon color={colors.text} isFilled={false} cutoutColor={colors.pastelRose} size={22} />}
          onPress={() => navigation.navigate({ name: 'SavedItems' })}
        />
        <AccountMenuRow title="Explore categories" description="Find new stores to follow" iconBackgroundColor={colors.pastelSky} icon={<ExploreIcon color={colors.text} size={22} />} onPress={() => navigation.switchTab('explore')} />
      </View>
      <Text style={[styles.sectionLabel, { color: colors.mutedText }]}>Selling on Kobbi</Text>
      <View style={styles.menu}>
        {session && session.managedStoreSlugs.length > 0 ? (
          session.managedStoreSlugs.map(storeSlug => (
            <AccountMenuRow
              key={storeSlug}
              title="Store appearance"
              description="Choose your store template and accent colour"
              iconBackgroundColor={colors.pastelMint}
              icon={<HomeIcon color={colors.text} size={22} />}
              onPress={() => navigation.navigate({ name: 'StoreAppearance', storeSlug })}
            />
          ))
        ) : (
          <AccountMenuRow
            title="Store appearance"
            description="Sign in as a seller to style your store"
            iconBackgroundColor={colors.pastelMint}
            icon={<HomeIcon color={colors.text} size={22} />}
            onPress={() => navigation.navigate({ name: 'SignIn' })}
          />
        )}
      </View>
      {session ? <PillButton label="Sign out" tone="outline" onPress={signOut} /> : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: { paddingHorizontal: spacing.screenEdge, paddingBottom: spacing.huge * 2, gap: spacing.large },
  welcome: { borderRadius: radii.large, padding: spacing.extraLarge, gap: spacing.medium, alignItems: 'center' },
  welcomeTitle: { fontSize: 20, fontWeight: '800', textAlign: 'center', letterSpacing: -0.4 },
  welcomeText: { fontSize: 14, textAlign: 'center', lineHeight: 20 },
  fullWidth: { alignSelf: 'stretch' },
  menu: { gap: spacing.small },
  sectionLabel: { fontSize: 13, fontWeight: '700', textTransform: 'uppercase', letterSpacing: 0.8, marginTop: spacing.small },
});
