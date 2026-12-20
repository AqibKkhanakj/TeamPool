export type UserRole = 'admin' | 'fan';

export type User = {
    id: number;
    name: string;
    role: UserRole;
};

export type Auth = {
    user: User | null;
};

export type Permissions = {
    viewAllocations: boolean;
    createAllocation: boolean;
};
