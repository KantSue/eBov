import { Pipe, PipeTransform } from '@angular/core';
import { libelleDe } from '../libelles';

@Pipe({ name: 'libelle' })
export class LibellePipe implements PipeTransform {
    transform(valeur: string | null | undefined): string {
        return libelleDe(valeur);
    }
}
