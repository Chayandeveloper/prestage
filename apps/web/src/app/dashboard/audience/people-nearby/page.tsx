import { redirect } from 'next/navigation';

export default function PeopleNearbyDisabledPage() {
  redirect('/dashboard/audience/plans');
}
