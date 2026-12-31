export type Service = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    details?: string | null;
    highlights?: string[] | null;
};
