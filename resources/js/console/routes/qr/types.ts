export type LinkRow = {
    id: string;
    code: string;
    destination_url: string;
    title: string | null;
    short_url?: string;
};

export type QrRow = {
    id: string;
    link_id: string | null;
    content: string;
    size: number;
    format: string;
    created_at: string;
    link?: { id: string; code: string; title: string | null; destination_url: string } | null;
};

export type QrResult = {
    qr: { id: string; size: number; format: string; content: string; link_id: string | null };
    svg: string;
};

export type QrMode = 'link' | 'url';
