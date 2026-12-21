import { Pipe, PipeTransform } from '@angular/core';
import { formatLitres } from '../libelles';

@Pipe({ name: 'litres' })
export class LitresPipe implements PipeTransform {
    transform(valeur: number | null | undefined): string {
        return formatLitres(valeur);
    }
}
