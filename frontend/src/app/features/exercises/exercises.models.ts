import { PaginationMeta } from '../members/members.models';

export type Difficulty = 'BEGINNER' | 'INTERMEDIATE' | 'ADVANCED';
export type ExerciseStatusFilter = 'ACTIVE' | 'INACTIVE' | 'ALL';

export interface Muscle {
  id: string;
  name: string;
}

export interface ExerciseMuscle {
  muscleId: string;
  name: string;
  isPrimary: boolean;
}

export interface Exercise {
  id: string;
  name: string;
  difficulty: Difficulty;
  description: string | null;
  instructions: string | null;
  videoUrl: string | null;
  isActive: boolean;
  category: {
    id: string;
    name: string;
    isActive: boolean;
  };
  muscles: ExerciseMuscle[];
  createdAt: string;
  updatedAt: string;
}

export interface ExerciseListResponse {
  data: Exercise[];
  meta: PaginationMeta;
}

export interface ExerciseListQuery {
  q?: string;
  categoryId?: string;
  difficulty?: Difficulty | '';
  muscleId?: string;
  status?: ExerciseStatusFilter;
  page?: number;
  perPage?: number;
  sort?: string;
  order?: 'asc' | 'desc';
}

export interface ExercisePayload {
  name: string;
  categoryId: string;
  difficulty: Difficulty;
  description: string | null;
  instructions: string | null;
  videoUrl: string | null;
  muscles: Array<{ muscleId: string; isPrimary: boolean }>;
}
