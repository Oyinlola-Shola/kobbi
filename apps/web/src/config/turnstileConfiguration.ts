const configuredTurnstileSiteKey = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY;

export const turnstileSiteKey: string | null = configuredTurnstileSiteKey ? configuredTurnstileSiteKey : null;

export const turnstileScriptUrl = "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";
