import { money } from '@/lib/format';

export type PublicPhase = { id: number; name: string; price: number; starts_at: string; ends_at: string | null; state: 'past' | 'current' | 'upcoming' };

export type PublicEvent = {
    id: number;
    name: string;
    description: string | null;
    location: string | null;
    starts_iso: string;
    date: string;
    time: string;
    day: string;
    month: string;
    image_url: string | null;
    image_mobile_url: string | null;
    price: number;
    available: number | null;
    ended: boolean;
    closed: string | null;
    payable: boolean;
    phases: PublicPhase[];
    url: string;
    action: string;
};

export const priceText = (value: number): string => (value ? money(value) : 'Sin costo');
