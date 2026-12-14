# Buyer settings

Account opens settings and the help centre in a native modal; no navigation routes or provider changes are required. The modal handles Android back and can be entered directly at the help centre.

Preferences are held in memory for the running app session, survive leaving or remounting Account, and are shared across sign-in changes. They reset when the app process restarts and are not saved to an account or backend. Currency and language are preferences only: prices remain in their original currency and the interface remains in English. Display mode uses React Native's app-wide Appearance override; System default clears that override and follows the device. Screens with fixed colors may not reflect the chosen mode.

The help centre contains local, expandable answers. It does not provide in-app support messaging. Signed-in buyers can open scoped order previews and return to the exact catalog products; these previews are not live purchase history.
