import type { ConfigContext, ExpoConfig } from 'expo/config';

export default ({ config }: ConfigContext): ExpoConfig => {
  const buildProfile = process.env.EAS_BUILD_PROFILE;
  const apiUrl = (process.env.EXPO_PUBLIC_API_URL || '').trim().toLowerCase();

  // Enforce strict HTTPS in production builds or whenever an https:// API endpoint is configured.
  const isStrictHttps = buildProfile === 'production' || apiUrl.startsWith('https://');
  const allowCleartext = !isStrictHttps;

  const existingPlugins = Array.isArray(config.plugins) ? config.plugins : [];
  const filteredPlugins = existingPlugins.filter((entry) => {
    const name = Array.isArray(entry) ? entry[0] : entry;
    return name !== 'expo-build-properties';
  });

  filteredPlugins.push([
    'expo-build-properties',
    {
      android: {
        usesCleartextTraffic: allowCleartext,
      },
    },
  ]);

  return {
    ...config,
    name: config.name || 'Jom Jaga Johor',
    slug: config.slug || 'jom-jaga-johor',
    plugins: filteredPlugins,
  };
};
