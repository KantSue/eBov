export interface INotificationResponse {
    "id": string;
    "type": string;
    "donnees": Record<string, unknown>;
    "lue_le": string | null;
    "recue_le": string | null;
}

export interface IListeNotificationsResponse {
    "data": INotificationResponse[];
    "meta": {
        "page_courante": number;
        "par_page": number;
        "total": number;
        "non_lues": number;
    };
}
