import { redirect } from 'next/navigation';

export default function RestaurantTablesBookingDisabledPage() {
  redirect('/dashboard/restaurant');
}
