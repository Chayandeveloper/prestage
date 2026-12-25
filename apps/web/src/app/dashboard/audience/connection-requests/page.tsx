import { redirect } from 'next/navigation';

export default function ConnectionRequestsDisabledPage() {
  redirect('/dashboard/audience/plans');
}
