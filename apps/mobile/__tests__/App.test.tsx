import ReactTestRenderer from 'react-test-renderer';
import App from '../App';

test('renders the Kobbi application shell', async () => {
  let renderedApplication: ReactTestRenderer.ReactTestRenderer | undefined;

  await ReactTestRenderer.act(() => {
    renderedApplication = ReactTestRenderer.create(<App />);
  });

  expect(renderedApplication?.root.findByProps({ accessibilityRole: 'header' }).props.children).toBe('Kobbi');
});
