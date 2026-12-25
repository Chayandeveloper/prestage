import { redirect } from 'next/navigation';

export default function RestaurantTablesDisabledPage() {
  redirect('/dashboard/restaurant');
}
