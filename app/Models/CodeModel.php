<?php

namespace App\Models;

use CodeIgniter\Model;

class CodeModel extends Model
{
    protected $table      = 'referral_code';
    protected $primaryKey = 'id_reff';
    protected $allowedFields = ['code', 'Referral', 'set_saldo', 'level', 'unlimited', 'used_count', 'used_by', 'created_by', 'acc_expiration'];
    protected $useTimestamps = true;

    public function getCode($limit = 10, $order_by = 'DESC', $createdBy = null)
    {
        if ($createdBy !== null) {
            $this->where('created_by', $createdBy);
        }
        $this->limit($limit);
        $this->orderBy($this->primaryKey, $order_by);
        return $this->get()->getResultObject();
    }

    public function countForCreator($createdBy = null)
    {
        if ($createdBy !== null) {
            $this->where('created_by', $createdBy);
        }
        return $this->countAllResults();
    }

    public function useReferral($code, $username = true)
    {
        $code = $this->checkCode($code);
        if ($code) {
            // Atomic increment; every successful registration is counted and
            // the code is locked to the username because codes are single-use.
            $builder = $this->db->table($this->table);
            $builder->where($this->primaryKey, $code->id_reff);
            $builder->set('used_count', 'used_count + 1', false);
            if ($username) {
                $builder->set('used_by', $username);
            }
            if ($builder->update()) {
                return true;
            }
        }
        return false;
    }
    /*
     * Made by @DARKESPYT
     * checkCode
     * Maded By @Usir_Died_Real
     * @param  mixed $code
     * @param  mixed $dehash default true
     * @return object
     */
    public function checkCode($code, $dehash = true)
    {
        $code = $dehash ? create_password($code, false) : $code;
        return $this->getWhere(['code' => $code])
            ->getRowObject();
    }
}
