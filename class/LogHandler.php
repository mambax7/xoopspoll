<?php declare(strict_types=1);

namespace XoopsModules\Xoopspoll;

/*
               XOOPS - PHP Content Management System
                   Copyright (c) 2000-2020 XOOPS.org
                      <https://xoops.org>
 This program is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 2 of the License, or
 (at your option) any later version.

 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting
 source code which is considered copyrighted (c) material of the
 original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.

 You should have received a copy of the GNU General Public License
 along with this program; if not, write to the Free Software
 Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307 USA
*/

/**
 * Log class for the XoopsPoll Module
 *
 * @copyright ::  {@link https://xoops.org/ XOOPS Project}
 * @license   ::  {@link https://www.gnu.org/licenses/gpl-2.0.html GNU GPL 2.0 or later}
 * @subpackage::  class
 * @since     ::  1.40
 * @author    ::  {@link https://www.myweb.ne.jp/ Kazumi Ono (AKA onokazu)}
 **/

use XoopsModules\Xoopspoll\{
    Helper,
    Utility
};

/**
 * Class LogHandler
 */
class LogHandler extends \XoopsPersistableObjectHandler
{
    /**
     * LogHandler::__construct()
     *
     * @param null|\XoopsDatabase $db
     * @param null $helper
     */
    public function __construct(?\XoopsDatabase $db = null, $helper = null)
    {
        parent::__construct($db, 'xoopspoll_log', Log::class, 'log_id');
    }

    /**
     * Delete all log entries by Option ID
     * @param int $option_id
     * @return bool $success
     */
    public function deleteByOptionId(int $option_id): bool
    {
        $criteria = new \Criteria('option_id', $option_id, '=');
        $success  = false !== $this->deleteAll($criteria); // rows removed, or false on failure

        return $success;
    }

    /**
     * Delete all log entries by Poll ID
     * @param int $pid
     * @return bool $success
     * @uses CriteriaCompo
     */
    public function deleteByPollId(int $pid): bool
    {
        $criteria = new \Criteria('poll_id', $pid, '=');
        $success  = false !== $this->deleteAll($criteria); // rows removed, or false on failure

        return $success;
    }

    /**
     * Gets all log entries by Poll ID
     * @param int $pid
     * @param string|null $sortby  sort all results by this field
     * @param string $orderby sort order (ASC, DESC)
     * @return array $success
     * @uses CriteriaCompo
     */
    public function getAllByPollId(int $pid, ?string $sortby = null, string $orderby = 'ASC'): array
    {
        $sortby   ??= 'time';
        $ret      = [];
        $criteria = new \CriteriaCompo();
        $criteria->add(new \Criteria('poll_id', $pid, '='));
        $criteria->setSort($sortby);
        $criteria->setOrder($orderby);
        $ret = &$this->getAll($criteria);

        return $ret;
    }

    /**
     * Get the total number of votes by the Poll ID
     * @param int $pid
     * @return int
     * @uses CriteriaCompo
     */
    public function getTotalVotesByPollId(int $pid): int
    {
        $criteria = new \Criteria('poll_id', $pid, '=');
        $numVotes = $this->getCount($criteria);

        return $numVotes;
    }

    /**
     * Get the total number of voters for a specific Poll
     * @param int $pid
     * @return int
     * @uses CriteriaCompo
     */
    public function getTotalVotersByPollId(int $pid): int
    {
        $criteria = new \CriteriaCompo();
        $criteria->add(new \Criteria('poll_id', $pid, '='));
        $criteria->setGroupBy('ip');
        $voterGrps = $this->getCount($criteria);
        //TODO Parameter '$voterGrps' type is not compatible with declaration
        $numVoters = \count($voterGrps);

        return $numVoters;
    }

    /**
     * Get the total number of votes for an option
     * @param int $option_id
     * @return int
     * @uses CriteriaCompo
     */
    public function getTotalVotesByOptionId(int $option_id): int
    {
        $criteria = new \Criteria('option_id', $option_id, '=');
        $votes    = $this->getCount($criteria);

        return $votes;
    }

    /** Serialize the second voter check and the entire ballot, including MyISAM cleanup. */
    public function recordBallot(Poll $poll, array $ids, int $uid, string $ip, int $time): bool
    {
        $pid = (int) $poll->getVar('poll_id');
        $conn = $this->db->conn;
        $table = $this->db->prefix('xoopspoll_log');
        $key = "SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ?), 256), 5)";
        $lock = [":$table:$pid"];
        $locked = false;
        $inserted = [];
        try {
            $result = $conn->execute_query($key, $lock);
            $locked = $result && (int) $result->fetch_row()[0] === 1;
            if (!$locked || $this->hasVoted($pid, $ip, $uid)) {
                return false;
            }
            $handler = Helper::getInstance()->getHandler('Option');
            $criteria = new \CriteriaCompo(new \Criteria('poll_id', $pid));
            $criteria->add(new \Criteria('option_id', $ids, 'IN'));
            $options = $handler->getAll($criteria);
            if (count($options) !== count($ids)) {
                return false;
            }
            foreach ($options as $option) {
                if (!$conn->execute_query(
                    "INSERT INTO $table (poll_id, option_id, ip, user_id, time) VALUES (?, ?, ?, ?, ?)",
                    [$pid, $option->getVar('option_id'), $ip, $uid, $time]
                )) {
                    throw new \RuntimeException('Cannot save ballot.');
                }
                $inserted[] = (int) $conn->insert_id;
            }
            foreach ($options as $option) {
                if (!$handler->updateCount($option)) {
                    throw new \RuntimeException('Cannot count option.');
                }
            }
            if (!Helper::getInstance()->getHandler('Poll')->updateCount($poll)) {
                throw new \RuntimeException('Cannot count ballot.');
            }
            return true;
        } catch (\Throwable $failure) {
            error_log("XoopsPoll: ballot failed for poll $pid (" . get_class($failure) . ').');
            // The shipped tables are MyISAM. Remove only IDs allocated to this attempt.
            if ($inserted) {
                try {
                    if (!$conn->query("DELETE FROM $table WHERE log_id IN (" . implode(',', $inserted) . ')')
                        || $conn->affected_rows !== count($inserted)) {
                        throw new \RuntimeException('Incomplete cleanup.');
                    }
                    if (count($inserted) === count($ids)) {
                        foreach ($options as $option) {
                            if (!$handler->updateCount($option)) {
                                throw new \RuntimeException('Cannot restore counts.');
                            }
                        }
                    }
                } catch (\Throwable) {
                    error_log("XoopsPoll: verify ballot cleanup for poll $pid.");
                }
            }
            return false;
        } finally {
            if ($locked) {
                try {
                    $conn->execute_query('SELECT RELEASE_LOCK(SHA2(CONCAT(DATABASE(), ?), 256))', $lock);
                } catch (\mysqli_sql_exception) {
                    error_log("XoopsPoll: cannot release vote lock for poll $pid.");
                }
            }
        }
    }

    /** Clear a poll's votes under the ballot lock, so a ballot arriving during the reset is either removed or fully counted. */
    public function resetPoll(Poll $poll): bool
    {
        $pid = (int) $poll->getVar('poll_id');
        $conn = $this->db->conn;
        $table = $this->db->prefix('xoopspoll_log');
        $lock = [":$table:$pid"];
        $locked = false;
        try {
            $result = $conn->execute_query('SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ?), 256), 5)', $lock);
            $locked = $result && (int) $result->fetch_row()[0] === 1;
            if (!$locked) {
                return false;
            }
            $options = $this->db->prefix('xoopspoll_option');

            return $conn->execute_query("DELETE FROM $table WHERE poll_id = ?", [$pid])
                && $conn->execute_query("UPDATE $options SET option_count = 0 WHERE poll_id = ?", [$pid])
                && Helper::getInstance()->getHandler('Poll')->updateCount($poll);
        } catch (\Throwable $failure) {
            error_log("XoopsPoll: reset failed for poll $pid (" . get_class($failure) . ').');

            return false;
        } finally {
            if ($locked) {
                try {
                    $conn->execute_query('SELECT RELEASE_LOCK(SHA2(CONCAT(DATABASE(), ?), 256))', $lock);
                } catch (\mysqli_sql_exception) {
                    error_log("XoopsPoll: cannot release vote lock for poll $pid.");
                }
            }
        }
    }

    /**
     * hasVoted indicates if user (logged in or not) has voted in a poll
     * @param int|null    $pid of the poll the check
     * @param string $ip  the ip address for this voter
     * @param int    $uid the XOOPS user id of this voter (0 for anon)
     * @return bool
     * @uses $_COOKIE
     */
    public function hasVoted(?int $pid, string $ip, int $uid = 0): bool
    {
//        $uid        = (int)$uid;
        $pid        = (int)$pid;
        $voted      = true;
        $votedPolls = Utility::getVoteCookie();
        //        $votedPolls = [];  //TESTING HACK TO BYPASS COOKIES
        $pollHandler = Helper::getInstance()->getHandler('Poll');
        $pollObj     = $pollHandler->get($pid);
        if ($pollObj) {
            $pollStarttime = $pollObj->getVar('start_time');
            $criteria      = new \CriteriaCompo();
            $criteria->add(new \Criteria('poll_id', $pid, '='));
            if ($uid > 0) {
                /**
                 *  {@internal check to see if vote was from before poll was started
                 *  and if so allow voting. This allows voting if poll is restarted
                 *  with new start date or if module is uninstalled and re-installed.}
                 */
                $criteria->add(new \Criteria('user_id', $uid, '='));
                $criteria->add(new \Criteria('time', (int)$pollStarttime, '>='));
                $vCount = $this->getCount($criteria);
                $voted  = $vCount > 0;
            } elseif (!empty($ip) && \filter_var($ip, \FILTER_VALIDATE_IP)) {
                $criteria->add(new \Criteria('ip', $ip, '='));
                $criteria->add(new \Criteria('time', (int)$pollStarttime, '>='));
                $criteria->add(new \Criteria('user_id', 0, '='));
                $vCount = $this->getCount($criteria);
                $voted  = $vCount > 0;
            } elseif (\array_key_exists($pid, $votedPolls) && ((int)$votedPolls[$pid] >= $pollStarttime)) {
                /* Check cookie to see if someone from this system has voted before */
                    $criteria = new \CriteriaCompo();
                    $criteria->add(new \Criteria('poll_id', $pid, '='));
                    $criteria->add(new \Criteria('time', (int)$pollStarttime, '>='));
                    $vCount = $this->getCount($criteria);
                    $voted  = $vCount > 0;
                } else {
                    $voted = false;
            }
        }

        return $voted;
    }
}
