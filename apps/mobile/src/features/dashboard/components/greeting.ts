export function timeOfDayGreeting(displayName: string, date = new Date()): string {
  const hour = date.getHours();
  const period = hour < 12 ? 'morning' : hour < 17 ? 'afternoon' : 'evening';
  return `Good ${period}, ${displayName}`;
}
