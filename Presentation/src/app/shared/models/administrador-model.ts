    export interface AdministradorModel {
    id?: number;
    usuario_id?: number;
    nombre_completo: string;
    username?: string;
    password?: string;
}
export type AdministradorCreateInput = Omit<AdministradorModel, 'id' | 'usuario_id'>;