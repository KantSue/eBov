export interface IApiErrorResponse {
    "message": string;
    "errors": Record<string, string[]> | null;
}
