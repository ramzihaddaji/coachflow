export interface Coach {
  id: string;
  email: string;
  roles: string[];
}

export interface ApiItemResponse<T> {
  data: T;
}

export interface Violation {
  field: string;
  message: string;
}

export interface ProblemDetails {
  type: string;
  title: string;
  status: number;
  violations: Violation[];
}
