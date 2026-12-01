/// <reference types="cypress" />
import knex from 'knex'

export default (on, config) => {
  on('task', {
    resetDatabase() {
      // Resetear tablas de prueba - esto depende de tu configuración
      // Puedes usar php artisan migrate:fresh --seed o similar
      return null
    },

    makeUserSeller({ email }) {
      const db = knex(config.dbConfig || {
        client: 'mysql',
        connection: {
          host: process.env.DB_HOST || '127.0.0.1',
          port: process.env.DB_PORT || 3306,
          user: process.env.DB_USERNAME || 'root',
          password: process.env.DB_PASSWORD || '',
          database: process.env.DB_DATABASE || 'colcasprimero',
        },
      })

      return db('users')
        .where('email', email)
        .update({ is_seller: true })
        .then(() => true)
        .catch(() => false)
        .finally(() => db.destroy())
    },

    makeUserDelivery({ email }) {
      const db = knex(config.dbConfig || {
        client: 'mysql',
        connection: {
          host: process.env.DB_HOST || '127.0.0.1',
          port: process.env.DB_PORT || 3306,
          user: process.env.DB_USERNAME || 'root',
          password: process.env.DB_PASSWORD || '',
          database: process.env.DB_DATABASE || 'colcasprimero',
        },
      })

      return db('users')
        .where('email', email)
        .update({ is_delivery: true })
        .then(() => true)
        .catch(() => false)
        .finally(() => db.destroy())
    },
  })

  return config
}
