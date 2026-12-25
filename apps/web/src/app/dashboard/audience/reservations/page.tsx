import { redirect } from 'next/navigation';

export default function AudienceReservationsDisabledPage() {
  redirect('/dashboard/audience');
}
