export type MemberStatus = 'ACTIVE' | 'INACTIVE';
export type MemberStatusFilter = MemberStatus | 'ALL';

export interface Member {
  id: string;
  firstName: string;
  lastName: string;
  phone: string;
  birthDate: string;
  enrolledAt: string;
  notes: string | null;
  status: MemberStatus;
  createdAt: string;
  updatedAt: string;
}

export interface PaginationMeta {
  page: number;
  perPage: number;
  total: number;
  totalPages: number;
}

export interface MemberListResponse {
  data: Member[];
  meta: PaginationMeta;
}

export interface MemberListQuery {
  page?: number;
  perPage?: number;
  sort?: string;
  order?: 'asc' | 'desc';
  q?: string;
  status?: MemberStatusFilter;
}

export interface CreateMemberPayload {
  firstName: string;
  lastName: string;
  phone: string;
  birthDate: string;
  enrolledAt: string;
  notes: string | null;
  confirmDuplicate?: boolean;
}

export interface UpdateMemberPayload {
  firstName: string;
  lastName: string;
  phone: string;
  birthDate: string;
  enrolledAt: string;
  notes: string | null;
  confirmDuplicate?: boolean;
}
