// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Calculates terms. The text is read by a small parser and never run as a script.
 *
 * @module     qtype_exhibit/calculator
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {button} from 'qtype_exhibit/util';

/** @type {Object<String, Function>} Functions of one number. */
const FUNCTIONS = {
    sqrt: Math.sqrt,
    ln: Math.log,
    log: Math.log10,
    exp: Math.exp,
    abs: Math.abs,
};

/** @type {String[]} Functions of an angle. */
const ANGLES = ['sin', 'cos', 'tan'];

/** @type {Array<Array<String>>} Keys: label and what they type. */
const KEYS = [
    ['sin', 'sin('], ['cos', 'cos('], ['tan', 'tan('], ['ln', 'ln('], ['log', 'log('],
    ['7'], ['8'], ['9'], ['\u00f7', '/'], ['('],
    ['4'], ['5'], ['6'], ['\u00d7', '*'], [')'],
    ['1'], ['2'], ['3'], ['\u2212', '-'], ['^'],
    ['0'], ['.'], ['%'], ['+'], ['\u221a', 'sqrt('],
    ['\u03c0', 'pi'], ['e'], ['!'], ['Ans', 'ans'],
];

/**
 * Factorial of a whole number.
 *
 * @param {Number} value
 * @returns {Number}
 */
const factorial = (value) => {
    if (!Number.isInteger(value) || value < 0 || value > 170) {
        return NaN;
    }
    let result = 1;
    for (let factor = 2; factor <= value; factor++) {
        result *= factor;
    }
    return result;
};

/** Reads one term from left to right. */
class Parser {
    /**
     * Cuts the text into signs.
     *
     * @param {String} text
     * @param {Object} options
     * @param {Boolean} options.degrees
     * @param {Number} options.ans Last result
     */
    constructor(text, options) {
        const plain = text.toLowerCase().replace(/\u00d7/g, '*').replace(/[\u00f7:]/g, '/').replace(/\u2212/g, '-')
            .replace(/\u03c0/g, 'pi').replace(/\u221a/g, 'sqrt').replace(/,/g, '.');
        this.signs = plain.match(/\d+\.?\d*(?:e[+-]?\d+)?|\.\d+|[a-z]+|\S/g) || [];
        this.options = options;
        this.depth = 0;
    }

    /**
     * Takes the next sign if it is one of these.
     *
     * @param {...String} wanted
     * @returns {String|null}
     */
    take(...wanted) {
        return wanted.includes(this.signs[0]) ? this.signs.shift() : null;
    }

    /**
     * Value of the whole text.
     *
     * @returns {Number}
     */
    result() {
        const value = this.sum();
        return this.signs.length ? NaN : value;
    }

    /**
     * Plus and minus.
     *
     * @returns {Number}
     */
    sum() {
        let value = this.product();
        for (let sign = this.take('+', '-'); sign; sign = this.take('+', '-')) {
            const next = this.product();
            value = sign === '+' ? value + next : value - next;
        }
        return value;
    }

    /**
     * Times and divided by, also without a sign as in 2pi.
     *
     * @returns {Number}
     */
    product() {
        let value = this.factor();
        for (;;) {
            const sign = this.take('*', '/');
            if (!sign && !/^(?:[a-z(])/.test(this.signs[0] || '')) {
                return value;
            }
            const next = this.factor();
            value = sign === '/' ? value / next : value * next;
        }
    }

    /**
     * Sign and power: -3^2 is -9.
     *
     * @returns {Number}
     */
    factor() {
        if (this.take('-')) {
            return -this.factor();
        }
        if (this.take('+')) {
            return this.factor();
        }
        let value = this.atom();
        for (let sign = this.take('!', '%'); sign; sign = this.take('!', '%')) {
            value = sign === '!' ? factorial(value) : value / 100;
        }
        return this.take('^') ? Math.pow(value, this.factor()) : value;
    }

    /**
     * A number, a constant, a function or a bracket.
     *
     * @returns {Number}
     */
    atom() {
        const sign = this.signs.shift() || '';
        if (/^[\d.]/.test(sign)) {
            return Number(sign);
        }
        const constants = {pi: Math.PI, e: Math.E, ans: this.options.ans};
        if (Object.hasOwn(constants, sign)) {
            return constants[sign];
        }
        if (sign === '(') {
            if (++this.depth > 50) {
                return NaN;
            }
            const value = this.sum();
            return this.take(')') || !this.signs.length ? value : NaN;
        }
        if (this.signs[0] !== '(') {
            return NaN;
        }
        const value = this.atom();
        if (Object.hasOwn(FUNCTIONS, sign)) {
            return FUNCTIONS[sign](value);
        }
        const unit = this.options.degrees ? Math.PI / 180 : 1;
        if (ANGLES.includes(sign)) {
            return Math[sign](value * unit);
        }
        const inverse = sign.replace(/^(?:arc|a)/, '');
        return inverse !== sign && ANGLES.includes(inverse) ? Math[`a${inverse}`](value) / unit : NaN;
    }
}

/**
 * Value of a term.
 *
 * @param {String} text
 * @param {Object} [options]
 * @returns {Number} NaN if the text is no term
 */
export const calculate = (text, options = {degrees: true, ans: 0}) => {
    const value = new Parser(text, options).result();
    // 0.1 + 0.2 is shown as 0.3, and the sine of 180 degrees as 0.
    return Math.abs(value) < 1e-14 ? 0 : Number(value.toPrecision(12));
};

/**
 * Prepares the window of the calculator.
 *
 * @param {HTMLElement} element
 * @param {Object} texts
 */
export const open = (element, texts) => {
    const input = element.querySelector('[data-region="calcinput"]');
    const result = element.querySelector('[data-region="calcresult"]');
    const keys = element.querySelector('[data-region="calckeys"]');
    const options = {degrees: true, ans: 0};
    const equals = () => {
        if (!input.value.trim()) {
            result.textContent = '';
            return;
        }
        const value = calculate(input.value, options);
        if (Number.isFinite(value)) {
            options.ans = value;
        }
        result.textContent = Number.isFinite(value) ? `= ${value}` : texts.wrong;
    };
    const press = (label, name, action, classes = 'qexh-key') => {
        const key = button(classes, '', label);
        if (name) {
            key.setAttribute('aria-label', name);
        }
        key.addEventListener('click', () => action(key));
        keys.append(key);
        return key;
    };
    KEYS.forEach(([label, text]) => press(label, '', () => {
        input.setRangeText(text || label, input.selectionStart, input.selectionEnd, 'end');
        input.focus();
    }));
    press('=', texts.equals, equals, 'qexh-key qexh-key-main');
    press('C', texts.clear, () => {
        input.value = '';
        result.textContent = '';
        input.focus();
    });
    press(texts.degrees, '', (key) => {
        options.degrees = !options.degrees;
        key.textContent = options.degrees ? texts.degrees : texts.radians;
    }, 'qexh-key qexh-key-wide');
    input.addEventListener('keydown', (event) => {
        // Without this, the return key would send the whole page of the quiz.
        if (event.key === 'Enter') {
            event.preventDefault();
            equals();
        }
    });
};
