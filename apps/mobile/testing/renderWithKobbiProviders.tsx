import type { KobbiCatalogApi, ReviewRemindersApi } from '@kobbi/api-contracts';
import { mockLoginAccounts, type MockLoginRole } from '@kobbi/mock-catalog';
import { useEffect, type ReactElement } from 'react';
import { Text } from 'react-native';
import ReactTestRenderer, { act, type ReactTestInstance, type ReactTestRenderer as Renderer } from 'react-test-renderer';
import { useAuthenticationSession } from '../src/app/providers/AuthenticationSessionProvider';
import { KobbiApplicationProviders } from '../src/app/providers/KobbiApplicationProviders';
import type { WorkspaceApis } from '../src/app/providers/WorkspaceApiProvider';
import { createMockAuthenticationService } from '../src/features/authentication/api/mockAuthenticationService';
import { createCartLineStore, type CartLineStore } from '../src/features/carts/api/cartLineStore';

type RenderOptions = { catalogApi?: KobbiCatalogApi; cartLineStore?: CartLineStore; isSignedIn?: boolean; signedInAs?: MockLoginRole; workspaceApis?: WorkspaceApis; reviewRemindersApi?: ReviewRemindersApi };

function SignedInSession({ children, role }: { children: ReactElement; role: MockLoginRole }) {
  const { session, signIn } = useAuthenticationSession();
  useEffect(() => {
    const account = mockLoginAccounts.find(candidate => candidate.role === role);
    if (!account) {
      throw new Error('The test account is not available.');
    }
    signIn({ email: account.email, password: account.password, turnstileToken: '', deviceName: 'Kobbi test' });
  }, [role, signIn]);
  return session ? children : null;
}

export async function flushPendingWork(delayMilliseconds = 0): Promise<void> {
  await act(async () => {
    await new Promise<void>(resolve => setTimeout(resolve, delayMilliseconds));
  });
}

export async function renderWithKobbiProviders(element: ReactElement, options: RenderOptions = {}): Promise<Renderer> {
  let renderer: Renderer | undefined;
  await act(async () => {
    renderer = ReactTestRenderer.create(
      <KobbiApplicationProviders
        catalogApi={options.catalogApi}
        authenticationService={createMockAuthenticationService(0)}
        reviewRemindersApi={options.reviewRemindersApi}
        workspaceApis={options.workspaceApis}
        cartLineStore={options.cartLineStore ?? createCartLineStore()}>
        {options.isSignedIn || options.signedInAs ? <SignedInSession role={options.signedInAs ?? 'store_owner'}>{element}</SignedInSession> : element}
      </KobbiApplicationProviders>,
    );
  });
  await flushPendingWork();
  await flushPendingWork();
  if (!renderer) {
    throw new Error('The component did not render.');
  }
  return renderer;
}

function flattenChildren(children: unknown): string {
  if (typeof children === 'string' || typeof children === 'number') {
    return String(children);
  }
  if (Array.isArray(children)) {
    return children.map(flattenChildren).join('');
  }
  return '';
}

export function readAllText(renderer: Renderer): string[] {
  return renderer.root.findAllByType(Text).map(textInstance => flattenChildren(textInstance.props.children));
}

export function hasText(renderer: Renderer, expectedText: string): boolean {
  return readAllText(renderer).some(text => text.includes(expectedText));
}

export function findPressableByLabel(renderer: Renderer, accessibilityLabel: string): ReactTestInstance {
  const matches = renderer.root.findAll(node => node.props.accessibilityLabel === accessibilityLabel && typeof node.props.onPress === 'function');
  if (matches.length === 0) {
    throw new Error(`No pressable element is labelled "${accessibilityLabel}".`);
  }
  return matches[0];
}

export function findByTestIdentifier(renderer: Renderer, testIdentifier: string): ReactTestInstance {
  return renderer.root.findAll(node => node.props.testID === testIdentifier)[0];
}

export function hasTestIdentifier(renderer: Renderer, testIdentifier: string): boolean {
  return renderer.root.findAll(node => node.props.testID === testIdentifier).length > 0;
}

export async function pressElement(element: ReactTestInstance): Promise<void> {
  await act(async () => {
    element.props.onPress();
  });
  await flushPendingWork();
}

export async function unmountRenderer(renderer: Renderer): Promise<void> {
  await act(async () => {
    renderer.unmount();
  });
}
