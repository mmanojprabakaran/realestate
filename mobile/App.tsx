import React, { useRef } from 'react';
import { NavigationContainer, NavigationContainerRef } from '@react-navigation/native';
import * as Notifications from 'expo-notifications';
import { StatusBar } from 'expo-status-bar';
import { AuthProvider } from './src/context/AuthContext';
import AppNavigator from './src/navigation/AppNavigator';

Notifications.setNotificationHandler({
  handleNotification: async () => ({ shouldShowAlert: true, shouldPlaySound: true, shouldSetBadge: true }),
});

export default function App() {
  const navRef = useRef<NavigationContainerRef<any>>(null);

  React.useEffect(() => {
    const sub = Notifications.addNotificationResponseReceivedListener((resp) => {
      const data = resp.notification.request.content.data as any;
      if (!navRef.current || !data) return;
      if (data.entity_type === 'property' && data.entity_id) {
        navRef.current.navigate('PropertyDetail', { id: Number(data.entity_id) });
      } else if (data.entity_type === 'enquiry' && data.entity_id) {
        navRef.current.navigate('EnquiryDetail', { id: Number(data.entity_id) });
      }
    });
    return () => sub.remove();
  }, []);

  return (
    <AuthProvider>
      <NavigationContainer ref={navRef}>
        <StatusBar style="dark" />
        <AppNavigator />
      </NavigationContainer>
    </AuthProvider>
  );
}
